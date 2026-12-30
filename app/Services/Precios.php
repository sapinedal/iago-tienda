<?php

namespace App\Services;

use App\Models\Componente;
use App\Models\Variante;
use Illuminate\Support\Facades\DB;

/** Pasa de lo que cuesta una joya a lo que se cobra por ella. */
class Precios
{
    /** Costo más la ganancia; el redondeo siempre es hacia arriba para no ganar menos. */
    public static function venta(int $costo, ?int $porcentaje = null): int
    {
        $precio = intdiv($costo * (100 + ($porcentaje ?? (int) ajuste('ganancia_porcentaje'))) + 99, 100);
        $multiplo = max(1, (int) ajuste('precio_redondeo'));

        return intdiv($precio + $multiplo - 1, $multiplo) * $multiplo;
    }

    /**
     * @param  array<array{componente_id?: int|string|null, cantidad?: int|string|null}>  $piezas
     * @return array{materiales: int, tejido: int, costo: int, ganancia: int, precio: int}
     */
    public static function calcular(array $piezas, int $tejido, int $porcentaje): array
    {
        $componentes = Componente::findMany(array_filter(array_column($piezas, 'componente_id')))->keyBy('id');
        $materiales = array_sum(array_map(
            fn (array $p) => $componentes->get($p['componente_id'] ?? null)?->costo(max(0, (int) ($p['cantidad'] ?? 0))) ?? 0, $piezas));
        $costo = $materiales + $tejido;
        $precio = self::venta($costo, $porcentaje);

        return ['materiales' => $materiales, 'tejido' => $tejido, 'costo' => $costo, 'ganancia' => $precio - $costo, 'precio' => $precio];
    }

    /**
     * Recalcula el precio de lo que tiene costo. Repetirlo da el mismo resultado.
     *
     * @param  bool  $preciosSonCostos  Donde falta el costo, toma como costo el precio que hay hoy.
     */
    public static function aplicarAlCatalogo(bool $preciosSonCostos): int
    {
        return DB::transaction(function () use ($preciosSonCostos) {
            $variantes = Variante::with(['producto' => fn ($q) => $q->withTrashed()->with('categoria')])->lockForUpdate()
                ->where(fn ($q) => $q->whereNotNull('costo')->when($preciosSonCostos, fn ($q) => $q->orWhereNotNull('precio')))->get();
            foreach ($variantes as $v) {
                $v->costo ??= $v->precio;
                $v->precio = self::venta($v->costo, $v->producto->ganancia());
                if ($v->precio_anterior !== null && $v->precio_anterior <= $v->precio) {
                    $v->precio_anterior = null;
                }
                $v->save();
            }

            return $variantes->count();
        });
    }
}
