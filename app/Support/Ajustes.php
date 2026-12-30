<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Ajustes
{
    private ?array $valores = null;

    public function todos(): array
    {
        return $this->valores ??= array_replace(
            config('tienda'),
            array_intersect_key(
                Cache::rememberForever('ajustes', fn () => DB::table('ajustes')->pluck('valor', 'clave')
                    ->map(fn ($v) => json_decode((string) $v, true))->all()),
                config('tienda'),
            ),
        );
    }

    public function get(string $clave): mixed
    {
        return $this->todos()[$clave] ?? null;
    }

    public function guardar(array $datos): void
    {
        $filas = collect($datos)->only(array_keys(config('tienda')))
            ->map(fn ($v, $k) => ['clave' => $k, 'valor' => json_encode($v, JSON_UNESCAPED_UNICODE)])->values()->all();
        DB::table('ajustes')->upsert($filas, ['clave'], ['valor']);
        Cache::forget('ajustes');
        $this->valores = null;
    }
}
