<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TipoCupon: string implements HasLabel
{
    case Porcentaje = 'porcentaje';
    case Valor = 'valor';
    case Envio = 'envio';

    public function getLabel(): string
    {
        return match ($this) {
            self::Porcentaje => 'Porcentaje de descuento',
            self::Valor => 'Valor fijo de descuento',
            self::Envio => 'Envío gratis',
        };
    }
}
