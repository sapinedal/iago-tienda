<?php

namespace App\Models;

use App\Enums\EstadoPedido;
use App\Services\MensajeWhatsApp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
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

    public function cupon(): BelongsTo
    {
        return $this->belongsTo(Cupon::class);
    }

    public function porConsultar(): bool
    {
        return $this->items->contains(fn (PedidoItem $i) => $i->precio === null);
    }

    public function urlWhatsApp(): string
    {
        return MensajeWhatsApp::url(ajuste('whatsapp'), MensajeWhatsApp::pedido($this));
    }

    /**
     * Cambia el estado y mantiene al día las existencias y el uso del cupón.
     * Bloquea las filas para que dos confirmaciones a la vez no vendan la misma pieza.
     */
    public function cambiarEstado(EstadoPedido $nuevo): void
    {
        DB::transaction(function () use ($nuevo) {
            $pedido = static::query()->lockForUpdate()->findOrFail($this->id);
            $antes = $pedido->estado;

            if ($nuevo->esEfectivo() && ! $antes->esEfectivo()) {
                $pedido->reservarCupon();
                $pedido->descontarExistencias();
            } elseif (! $nuevo->esEfectivo() && $antes->esEfectivo()) {
                $pedido->devolverExistencias();
            }
            $pedido->update(['estado' => $nuevo]);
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
