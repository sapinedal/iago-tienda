<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EstadoPedido: string implements HasColor, HasLabel
{
    case Iniciado = 'iniciado';
    case Confirmado = 'confirmado';
    case Pagado = 'pagado';
    case Enviado = 'enviado';
    case Cancelado = 'cancelado';

    /** Estados que descuentan existencias, gastan el cupón y suman como venta. */
    public static function efectivos(): array
    {
        return [self::Confirmado, self::Pagado, self::Enviado];
    }

    public function esEfectivo(): bool
    {
        return in_array($this, self::efectivos(), true);
    }

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Iniciado => 'warning',
            self::Confirmado => 'info',
            self::Pagado => 'success',
            self::Enviado => 'gray',
            self::Cancelado => 'danger',
        };
    }
}
