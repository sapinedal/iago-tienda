<?php

namespace App\Filament\Auth;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Facades\RateLimiter;

class Acceso extends Login
{
    private const INTENTOS_POR_HORA = 15;

    /** Además del límite por minuto de Filament: frena a quien prueba claves con paciencia. */
    public function authenticate(): ?LoginResponse
    {
        if (RateLimiter::tooManyAttempts($this->claveIntentos(), self::INTENTOS_POR_HORA)) {
            Notification::make()->danger()->title('Demasiados intentos fallidos')
                ->body('Vuelve a intentarlo en '.(int) ceil(RateLimiter::availableIn($this->claveIntentos()) / 60).' minutos.')->send();

            return null;
        }

        return parent::authenticate();
    }

    protected function throwFailureValidationException(): never
    {
        RateLimiter::hit($this->claveIntentos(), 3600);

        parent::throwFailureValidationException();
    }

    /** En la app del celular se espera seguir dentro al volver a abrirla. */
    protected function getRememberFormComponent(): Component
    {
        return parent::getRememberFormComponent()->default(true);
    }

    private function claveIntentos(): string
    {
        return 'acceso-fallido:'.request()->ip();
    }
}
