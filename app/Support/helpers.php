<?php

use App\Support\Ajustes;

/** Lee un ajuste editable desde el panel. */
function ajuste(string $clave): mixed
{
    return app(Ajustes::class)->get($clave);
}

function pesos(int|float|null $valor): string
{
    return $valor === null ? 'A consultar' : '$'.number_format($valor, 0, ',', '.');
}

/** Lee un valor escrito como 440000, 440.000 o $440.000. Nulo si no es un precio válido. */
function leerPesos(string $texto): ?int
{
    $limpio = ltrim(trim($texto), '$ ');
    if (! preg_match('/^(\d{1,10}|\d{1,3}(\.\d{3}){1,3})$/', $limpio)) {
        return null;
    }
    $valor = (int) str_replace('.', '', $limpio);

    return $valor <= 9999999999 ? $valor : null;
}
