<?php

namespace App\Models;

use App\Enums\EstadoPedido;
use App\Services\MensajeWhatsApp;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Pedido extends Model
{
    protected $table = 'pedidos';

    protected $guarded = [];

    protected $attributes = ['estado' => 'iniciado'];

    protected $casts = [
        'estado' => EstadoPedido::class, 'envio_gratis' => 'boolean', 'acepto_datos_en' => 'datetime',
        'subtotal' => 'integer', 'descuento' => 'integer', 'envio' => 'integer', 'total' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class)->orderBy('id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class)->orderBy('pagado_en')->orderBy('id');
    }

    public function cuotas(): HasMany
    {
        return $this->hasMany(Cuota::class)->orderBy('vence_en')->orderBy('numero');
    }

    #[Scope]
    protected function vigente(Builder $q): void
    {
        $q->where('estado', '!=', EstadoPedido::Cancelado);
    }

    /** Ventas confirmadas a las que les falta plata. */
    #[Scope]
    protected function porCobrar(Builder $q): void
    {
        $q->whereIn('estado', EstadoPedido::efectivos())
            ->whereRaw('pedidos.total > (select coalesce(sum(valor), 0) from pagos where pagos.pedido_id = pedidos.id)');
    }

    /** Primero lo más vencido y al final lo que no tiene fecha. Misma cuenta que faltaPorCuota(), en SQL. */
    #[Scope]
    protected function porProximaFecha(Builder $q): void
    {
        $q->orderByRaw('(select min(c.vence_en) from (
                select vence_en, sum(valor) over (order by vence_en, numero) as acumulado, sum(valor) over () as plan from cuotas where pedido_id = pedidos.id
            ) c where c.acumulado > (select coalesce(sum(valor), 0) from pagos where pedido_id = pedidos.id) - greatest(0, pedidos.total - c.plan)) asc nulls last')->orderBy('id');
    }

    public function pagado(): int
    {
        return (int) $this->pagos->sum('valor');
    }

    public function saldo(): int
    {
        return max(0, $this->total - $this->pagado());
    }

    /**
     * Lo que falta de cada cuota. Los pagos cubren primero la más antigua; lo pagado antes del plan no cuenta.
     *
     * @return array<int, int> [cuota_id => falta]
     */
    public function faltaPorCuota(): array
    {
        $abonado = max(0, $this->pagado() - max(0, $this->total - (int) $this->cuotas->sum('valor')));

        return $this->cuotas->mapWithKeys(function (Cuota $c) use (&$abonado) {
            $cubierto = min($abonado, $c->valor);
            $abonado -= $cubierto;

            return [$c->id => $c->valor - $cubierto];
        })->all();
    }

    public function proximaCuota(): ?Cuota
    {
        $falta = $this->faltaPorCuota();

        return $this->estado->esEfectivo() ? $this->cuotas->first(fn (Cuota $c) => $falta[$c->id] > 0) : null;
    }

    /** Lo que falta de las cuotas cuya fecha ya pasó. */
    public function vencido(): int
    {
        $falta = $this->faltaPorCuota();

        return $this->estado->esEfectivo() ? (int) $this->cuotas->filter(fn (Cuota $c) => $c->vence_en->lt(today()))->sum(fn (Cuota $c) => $falta[$c->id]) : 0;
    }

    /** Un abono o el pago completo. Al quedar sin saldo, el pedido pasa a pagado. */
    public function registrarPago(int $valor, string $fecha, ?string $medio = null, ?string $nota = null): void
    {
        DB::transaction(function () use ($valor, $fecha, $medio, $nota) {
            $pedido = static::query()->lockForUpdate()->findOrFail($this->id);
            $error = match (true) {
                $pedido->estado === EstadoPedido::Cancelado => 'El pedido está cancelado.',
                $pedido->porConsultar() => 'Primero acuerda el precio de todas las piezas.',
                $valor < 1 || $valor > $pedido->saldo() => 'El pago debe ser mayor que cero y no pasar del saldo: '.pesos($pedido->saldo()).'.',
                default => null,
            };
            if ($error) {
                throw ValidationException::withMessages(['valor' => $error]);
            }
            $pedido->pagos()->create(['valor' => $valor, 'pagado_en' => $fecha, 'medio' => $medio, 'nota' => $nota]);
            $pedido->unsetRelation('pagos');
            if ($pedido->saldo() === 0 && in_array($pedido->estado, [EstadoPedido::Iniciado, EstadoPedido::Confirmado], true)) {
                $pedido->cambiarEstado(EstadoPedido::Pagado);
            }
        });
        $this->refresh();
    }

    public function borrarPago(Pago $pago): void
    {
        DB::transaction(function () use ($pago) {
            $pedido = static::query()->lockForUpdate()->findOrFail($this->id);
            $pedido->pagos()->whereKey($pago->id)->delete();
            if ($pedido->estado === EstadoPedido::Pagado && $pedido->saldo() > 0) {
                $pedido->cambiarEstado(EstadoPedido::Confirmado);
            }
        });
        $this->refresh();
    }

    /** Reparte el saldo en cuotas y reemplaza el plan anterior. Una sola cuota equivale a una fecha de pago. */
    public function planificarPagos(int $cuotas, string $primera, string $frecuencia = 'mensual'): void
    {
        DB::transaction(function () use ($cuotas, $primera, $frecuencia) {
            $pedido = static::query()->lockForUpdate()->findOrFail($this->id);
            $saldo = $pedido->saldo();
            if (! $pedido->estado->esEfectivo() || $cuotas < 1 || $saldo < $cuotas) {
                throw ValidationException::withMessages(['cuotas' => 'El pedido debe estar confirmado y tener saldo por pagar.']);
            }
            $pedido->cuotas()->delete();
            $valor = intdiv($saldo, $cuotas);
            $inicio = Carbon::parse($primera)->startOfDay();
            for ($i = 0; $i < $cuotas; $i++) {
                $pedido->cuotas()->create([
                    'numero' => $i + 1,
                    'valor' => $i === $cuotas - 1 ? $saldo - $valor * $i : $valor,
                    'vence_en' => match ($frecuencia) {
                        'semanal' => $inicio->copy()->addWeeks($i),
                        'quincenal' => $inicio->copy()->addDays(15 * $i),
                        default => $inicio->copy()->addMonthsNoOverflow($i),
                    },
                ]);
            }
        });
        $this->refresh();
    }

    public function cupon(): BelongsTo
    {
        return $this->belongsTo(Cupon::class);
    }

    public function porConsultar(): bool
    {
        return $this->items->contains(fn (PedidoItem $i) => $i->precio === null);
    }

    public function numerar(): void
    {
        $this->update(['numero' => ajuste('prefijo_pedido').'-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT)]);
    }

    /**
     * Registra una venta hecha fuera de la tienda. Si no alcanzan las existencias no se guarda nada.
     *
     * @param  array{nombre: string, telefono: ?string, ciudad: ?string, origen: string, created_at: string, envio: ?int, estado: EstadoPedido|string, forma_pago?: string, abono?: ?int, cuotas?: int, primera_fecha?: string, frecuencia?: ?string, nota_interna: ?string, items: array<array{variante_id?: ?int, nombre?: ?string, material?: ?string, precio: int, cantidad: int}>}  $datos
     */
    public static function crearManual(array $datos): self
    {
        return DB::transaction(function () use ($datos) {
            $variantes = Variante::with('producto')->findMany(array_filter(array_column($datos['items'], 'variante_id')))->keyBy('id');
            $items = array_map(function (array $i) use ($variantes) {
                $v = filled($i['variante_id'] ?? null) ? $variantes[$i['variante_id']] : null;

                return [
                    'variante_id' => $v?->id, 'producto_id' => $v?->producto_id, 'nombre' => $v?->producto->nombre ?? $i['nombre'],
                    'material' => $v?->material ?? (string) ($i['material'] ?? ''), 'opcion' => $v?->opcionConNombre() ?? '',
                    'precio' => (int) $i['precio'], 'cantidad' => (int) $i['cantidad'],
                ];
            }, array_values($datos['items']));
            $subtotal = array_sum(array_map(fn (array $i) => $i['precio'] * $i['cantidad'], $items));

            $pedido = static::create([
                'clave' => (string) Str::uuid(), 'nombre' => $datos['nombre'], 'ciudad' => $datos['ciudad'] ?? null,
                'telefono' => filled($datos['telefono'] ?? null) ? MensajeWhatsApp::telefono($datos['telefono']) : null,
                'origen' => $datos['origen'], 'nota_interna' => $datos['nota_interna'] ?? null, 'created_at' => $datos['created_at'],
                'subtotal' => $subtotal, 'envio' => $datos['envio'] ?? null, 'envio_gratis' => ($datos['envio'] ?? null) === 0,
                'total' => $subtotal + (int) ($datos['envio'] ?? 0),
            ]);
            $pedido->numerar();
            $pedido->items()->createMany($items);
            $estado = $datos['estado'] instanceof EstadoPedido ? $datos['estado'] : EstadoPedido::from($datos['estado']);
            $fecha = $pedido->created_at->toDateString();
            if ($estado !== EstadoPedido::Iniciado) {
                $pedido->cambiarEstado($estado, $fecha);
            }
            $forma = $datos['forma_pago'] ?? 'completo';
            $abono = match ($forma) {
                'completo' => $pedido->saldo(),
                'cuotas' => (int) ($datos['abono'] ?? 0),
                default => 0,
            };
            if ($abono > 0) {
                $pedido->registrarPago($abono, $fecha);
            }
            if ($forma === 'cuotas' && $pedido->saldo() > 0) {
                $pedido->planificarPagos((int) $datos['cuotas'], $datos['primera_fecha'], $datos['frecuencia'] ?? 'mensual');
            }

            return $pedido;
        });
    }

    public function urlWhatsApp(): string
    {
        return MensajeWhatsApp::url(ajuste('whatsapp'), MensajeWhatsApp::pedido($this));
    }

    /**
     * Cambia el estado y mantiene al día las existencias, el uso del cupón y los pagos (pagado registra el saldo).
     * Bloquea las filas para que dos confirmaciones a la vez no vendan la misma pieza.
     */
    public function cambiarEstado(EstadoPedido $nuevo, ?string $fecha = null): void
    {
        DB::transaction(function () use ($nuevo, $fecha) {
            $pedido = static::query()->lockForUpdate()->findOrFail($this->id);
            $antes = $pedido->estado;

            if ($nuevo->esEfectivo() && ! $antes->esEfectivo()) {
                $pedido->reservarCupon();
                $pedido->descontarExistencias();
            } elseif (! $nuevo->esEfectivo() && $antes->esEfectivo()) {
                $pedido->devolverExistencias();
            }
            $pedido->update(['estado' => $nuevo]);
            if ($nuevo === EstadoPedido::Pagado && $pedido->saldo() > 0) {
                $pedido->pagos()->create(['valor' => $pedido->saldo(), 'pagado_en' => $fecha ?? today()]);
            }
        });
        $this->refresh();
    }

    private function reservarCupon(): void
    {
        $cupon = $this->cupon_id ? Cupon::query()->lockForUpdate()->find($this->cupon_id) : null;
        if (! $cupon) {
            return;
        }
        if ($cupon->limite_usos !== null && $cupon->usos()->count() >= $cupon->limite_usos) {
            throw ValidationException::withMessages(['estado' => "El cupón {$cupon->codigo} ya completó sus usos. Quítalo del pedido o aumenta el límite."]);
        }
        if ($cupon->limite_por_cliente !== null && $cupon->usos()->where('telefono', $this->telefono)->count() >= $cupon->limite_por_cliente) {
            throw ValidationException::withMessages(['estado' => "Este cliente ya usó el cupón {$cupon->codigo}. Quítalo del pedido o aumenta el límite."]);
        }
    }

    private function descontarExistencias(): void
    {
        foreach ($this->items()->whereNotNull('variante_id')->reorder('variante_id')->get() as $item) {
            $variante = Variante::query()->lockForUpdate()->find($item->variante_id);
            if (! $variante || $variante->existencias === null) {
                continue;
            }
            if ($variante->existencias < $item->cantidad) {
                throw ValidationException::withMessages(['estado' => "No alcanzan las existencias de {$item->nombre} ({$item->detalle()}): quedan {$variante->existencias} y el pedido lleva {$item->cantidad}."]);
            }
            $variante->decrement('existencias', $item->cantidad);
            $item->update(['descontado' => $item->cantidad]);
        }
    }

    private function devolverExistencias(): void
    {
        foreach ($this->items()->where('descontado', '>', 0)->reorder('variante_id')->get() as $item) {
            Variante::query()->whereKey($item->variante_id)->whereNotNull('existencias')->increment('existencias', $item->descontado);
            $item->update(['descontado' => 0]);
        }
    }

    public function quitarCupon(): void
    {
        // Si el cupón era de envío gratis, vuelve a regir el envío normal de la tienda.
        $envio = $this->cupon_codigo && ! $this->descuento ? ajuste('envio_valor') : $this->envio;
        $this->update([
            'cupon_id' => null, 'cupon_codigo' => null, 'descuento' => 0,
            'envio' => $envio, 'envio_gratis' => $envio === 0,
            'total' => $this->subtotal + (int) $envio,
        ]);
    }

    /** Fija precios acordados y envío, y recalcula el total. $precios: [item_id => precio|null] */
    public function acordarValores(array $precios, ?int $envio): void
    {
        DB::transaction(function () use ($precios, $envio) {
            foreach ($this->items as $item) {
                if (array_key_exists($item->id, $precios)) {
                    $item->update(['precio' => $precios[$item->id]]);
                }
            }
            $subtotal = $this->items()->get()->sum(fn ($i) => (int) $i->precio * $i->cantidad);
            $descuento = min($this->descuento, $subtotal);
            $this->update([
                'subtotal' => $subtotal, 'descuento' => $descuento, 'envio' => $envio,
                'envio_gratis' => $envio === 0, 'total' => $subtotal - $descuento + (int) $envio,
            ]);
        });
        $this->refresh();
    }
}
