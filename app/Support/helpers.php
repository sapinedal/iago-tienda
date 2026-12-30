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
