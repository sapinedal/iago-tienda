<?php

namespace App\Filament\Support;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

class Campos
{
    /** Nombre y enlace; el enlace se propone solo mientras no se haya escrito uno. */
    public static function nombreYEnlace(int $max): array
    {
        return [
            TextInput::make('nombre')->required()->maxLength($max)->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state, ?string $old) {
                    if (blank($get('slug')) || $get('slug') === Str::slug((string) $old)) {
                        $set('slug', Str::slug((string) $state));
                    }
                }),
            TextInput::make('slug')->label('Enlace')->required()->maxLength($max + 20)
                ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')->validationMessages(['regex' => 'Usa solo minúsculas, números y guiones.'])
                ->unique(ignoreRecord: true)
                ->helperText('Parte final de la dirección web. Si lo cambias, los enlaces ya compartidos dejan de funcionar.'),
        ];
    }

    public static function pesos(string $campo): TextInput
    {
        return TextInput::make($campo)->numeric()->integer()->minValue(0)->maxValue(9999999999)->prefix('$');
    }

    /** Solo imágenes de mapa de bits: un SVG subido podría traer código. */
    public static function imagen(string $campo, string $carpeta, int $ancho = 1600): FileUpload
    {
        return FileUpload::make($campo)->disk('public')->visibility('public')->directory($carpeta)
            ->image() // va antes: por sí sola admite cualquier image/*, incluido SVG
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(8192)
            ->automaticallyResizeImagesMode('contain')->automaticallyResizeImagesToWidth((string) $ancho)
            ->automaticallyResizeImagesToHeight((string) (int) ($ancho * 1.25))->automaticallyUpscaleImagesWhenResizing(false);
    }
}
