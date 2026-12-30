<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Logo o ícono de cada forma de pago, según su nombre. */
class MediosPago
{
    /** Marcas con logo propio en public/tienda/img/bancos. El color es el fondo, para los logos de letras blancas. */
    private const MARCAS = [
        'bre-b' => null, 'bancolombia' => null, 'nequi' => null, 'daviplata' => null, 'davivienda' => '#C8202C', 'bbva' => null, 'banco-de-bogota' => '#1B3F9C',
    ];

    private const ICONOS = ['contraentrega' => 'truck', 'contra-entrega' => 'truck', 'efectivo' => 'banknotes', 'tarjeta' => 'credit-card', 'datafono' => 'credit-card'];

    /** @return array{url: string, fondo: ?string}|null */
    public static function logo(string $nombre, ?string $subido = null): ?array
    {
        if (filled($subido)) {
            return ['url' => Storage::disk(config('filesystems.medios'))->url($subido), 'fondo' => null];
        }
        $marca = self::buscar($nombre, array_keys(self::MARCAS));

        return $marca ? ['url' => asset("tienda/img/bancos/{$marca}.svg"), 'fondo' => self::MARCAS[$marca]] : null;
    }

    public static function icono(string $nombre): string
    {
        return 'heroicon-o-'.(self::ICONOS[self::buscar($nombre, array_keys(self::ICONOS)) ?? ''] ?? 'wallet');
    }

    /** @param  list<string>  $claves */
    private static function buscar(string $nombre, array $claves): ?string
    {
        return collect($claves)->first(fn (string $c) => Str::contains('-'.Str::slug($nombre).'-', "-{$c}-"));
    }
}
