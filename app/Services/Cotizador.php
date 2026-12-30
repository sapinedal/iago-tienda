<?php

namespace App\Services;

use App\Enums\TipoCupon;
use App\Models\Cupon;
use App\Models\Variante;
use Illuminate\Support\Collection;

/**
 * Única fuente de los precios de un pedido. Nada de lo que envía el navegador
 * (precios, descuentos, totales) se usa para calcular.
 */
class Cotizador
{
    public const MAX_POR_PIEZA = 20;

    /** @param array<int, array{variante_id:int, cantidad:int}> $items */
    public function cotizar(array $items, ?string $codigo = null, ?string $telefono = null): array
    {
        $avisos = [];
        $lineas = $this->lineas($items, $avisos);
        $conPrecio = $lineas->whereNotNull('precio');
        $subtotal = (int) $conPrecio->sum('subtotal');

        $cupon = null;
        $error = null;
        $descuento = 0;
        $gratis = false;
        if (filled($codigo) && $lineas->isNotEmpty()) {
            $cupon = Cupon::with('productos:id', 'categorias:id')->firstWhere('codigo', Cupon::normalizar($codigo));
            $cubierto = $cupon ? (int) $conPrecio->filter(fn ($l) => $cupon->cubre($l['producto']))->sum('subtotal') : 0;
            $error = $this->errorDeCupon($cupon, $subtotal, $cubierto, $lineas, $telefono);
            if ($error) {
                $cupon = null;
            } else {
                $descuento = $this->descuento($cupon, $cubierto);
                $gratis = $cupon->tipo === TipoCupon::Envio;
            }
        }

        $desde = ajuste('envio_gratis_desde');
        $gratis = $gratis || ($desde !== null && $subtotal > 0 && $subtotal - $descuento >= (int) $desde);
        $envio = $gratis ? 0 : (ajuste('envio_valor') === null ? null : (int) ajuste('envio_valor'));

        return [
            'lineas' => $lineas->values(),
            'subtotal' => $subtotal,
            'por_consultar' => $lineas->contains(fn ($l) => $l['precio'] === null),
            'cupon' => $cupon,
            'cupon_error' => $error,
            'descuento' => $descuento,
            'envio' => $envio,
            'envio_gratis' => $gratis,
            'total' => $subtotal - $descuento + (int) $envio,
            'avisos' => $avisos,
        ];
    }

    private function lineas(array $items, array &$avisos): Collection
    {
        $cantidades = collect($items)->groupBy('variante_id')->map(fn ($g) => (int) $g->sum('cantidad'));
        $variantes = Variante::with('producto.fotos')->whereIn('id', $cantidades->keys())
            ->whereHas('producto', fn ($q) => $q->publicado())->get()->keyBy('id');

        if ($cantidades->keys()->contains(fn ($id) => ! $variantes->get($id)?->disponible())) {
            $avisos[] = 'Quitamos una pieza que ya no está disponible.';
        }

        return $cantidades->map(function (int $cantidad, int $id) use ($variantes, &$avisos) {
            $v = $variantes->get($id);
            if (! $v?->disponible()) {
                return null;
            }
            $maximo = min(self::MAX_POR_PIEZA, $v->existencias ?? self::MAX_POR_PIEZA);
            if ($cantidad > $maximo) {
                $avisos[] = "De {$v->producto->nombre} puedes pedir hasta {$maximo}.";
                $cantidad = $maximo;
            }

            return [
                'variante_id' => $v->id,
                'producto' => $v->producto,
                'nombre' => $v->producto->nombre,
                'material' => $v->material,
                'opcion' => $v->opcion === '' ? '' : trim(($v->producto->nombre_opcion ?: 'Opción').': '.$v->opcion),
                'precio' => $v->precio,
                'cantidad' => $cantidad,
                'maximo' => $maximo,
                'subtotal' => $v->precio === null ? null : $v->precio * $cantidad,
            ];
        })->filter();
    }

    private function errorDeCupon(?Cupon $c, int $subtotal, int $cubierto, Collection $lineas, ?string $telefono): ?string
    {
        return match (true) {
            ! $c || ! $c->activo || $c->inicia_en?->isFuture() => 'Ese cupón no existe o no está activo.',
            (bool) $c->vence_en?->isPast() => 'Ese cupón ya venció.',
            $c->limite_usos !== null && $c->usos()->count() >= $c->limite_usos => 'Ese cupón ya completó sus usos.',
            ! $lineas->contains(fn ($l) => $c->cubre($l['producto'])) => 'Ese cupón no aplica a las piezas de tu pedido.',
            $c->compra_minima !== null && $subtotal < $c->compra_minima => 'Ese cupón necesita una compra mínima de '.pesos($c->compra_minima).'.',
            $c->tipo !== TipoCupon::Envio && $cubierto === 0 => 'Ese cupón no aplica a piezas con precio a consultar.',
            $telefono !== null && $c->limite_por_cliente !== null
                && $c->usos()->where('telefono', $telefono)->count() >= $c->limite_por_cliente => 'Ya usaste ese cupón.',
            default => null,
        };
    }

    private function descuento(Cupon $c, int $cubierto): int
    {
        $valor = match ($c->tipo) {
            TipoCupon::Porcentaje => intdiv($cubierto * min(100, $c->valor), 100),
            TipoCupon::Valor => $c->valor,
            TipoCupon::Envio => 0,
        };

        return min($valor, $cubierto, $c->tipo === TipoCupon::Porcentaje && $c->descuento_maximo !== null ? $c->descuento_maximo : PHP_INT_MAX);
    }
}
