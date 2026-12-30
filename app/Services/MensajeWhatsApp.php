<?php

namespace App\Services;

use App\Models\Pedido;

class MensajeWhatsApp
{
    public const ETIQUETAS = ['numero', 'productos', 'subtotal', 'descuento', 'envio', 'total', 'nombre', 'telefono', 'ciudad', 'nota'];

    public static function url(?string $numero, string $texto): string
    {
        return 'https://wa.me/'.preg_replace('/\D/', '', (string) $numero).'?text='.rawurlencode($texto);
    }

    public static function telefono(string $valor): string
    {
        $n = preg_replace('/\D/', '', $valor);

        return strlen($n) === 10 ? ajuste('indicativo').$n : $n;
    }

    public static function pedido(Pedido $p): string
    {
        $extra = $p->porConsultar();
        $datos = [
            'numero' => $p->numero,
            'productos' => $p->items->map(fn ($i) => "{$i->cantidad} × ".collect([$i->nombre, $i->material, $i->opcion])->filter()->implode(', ')
                .' — '.($i->precio === null ? 'precio a consultar' : pesos($i->precio * $i->cantidad)))->implode("\n"),
            'subtotal' => $p->descuento || $p->envio ? pesos($p->subtotal) : '',
            'descuento' => $p->descuento ? '-'.pesos($p->descuento)." (cupón {$p->cupon_codigo})" : '',
            'envio' => $p->envio_gratis ? 'gratis'.($p->cupon_codigo && ! $p->descuento ? " (cupón {$p->cupon_codigo})" : '') : ($p->envio === null ? 'por acordar' : pesos($p->envio)),
            'total' => $extra ? ($p->subtotal ? pesos($p->total).' + piezas a consultar' : 'a consultar') : pesos($p->total),
            'nombre' => $p->nombre,
            'telefono' => '+'.$p->telefono,
            'ciudad' => $p->ciudad,
            'nota' => (string) $p->nota,
        ];

        // Una línea cuyas etiquetas quedan todas vacías no se envía (por ejemplo, "Descuento:" sin cupón).
        $lineas = collect(preg_split('/\R/', (string) ajuste('mensaje_pedido')))->filter(function ($linea) use ($datos) {
            preg_match_all('/\{(\w+)\}/', $linea, $m);
            $usadas = array_intersect($m[1], self::ETIQUETAS);

            return ! $usadas || collect($usadas)->contains(fn ($e) => $datos[$e] !== '' && $datos[$e] !== null);
        })->implode("\n");

        // strtr reemplaza en una sola pasada: lo que escribe el cliente nunca se interpreta como etiqueta.
        return trim(strtr($lineas, collect($datos)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all()));
    }
}
