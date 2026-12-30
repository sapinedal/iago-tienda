<?php

namespace App\Filament\Support;

use App\Models\Producto;
use App\Models\User;
use App\Services\Precios;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\RawJs;
use Filament\Tables\Columns\IconColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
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

    /** Separa los miles mientras se escribe. */
    public static function mascaraPesos(): RawJs
    {
        return RawJs::make("\$money(\$input, ',', '.', 0)");
    }

    /** Pesos colombianos: se escriben y se ven como 440.000, y se guardan como 440000. */
    public static function pesos(string $campo): TextInput
    {
        return TextInput::make($campo)->numeric()->integer()->type('text')->inputMode('numeric')
            ->mask(self::mascaraPesos())->stripCharacters('.')
            ->minValue(0)->maxValue(9999999999)->prefix('$')->suffix('COP');
    }

    /** Costo que, al escribirlo, propone el precio de venta con la ganancia de la joya. */
    public static function costo(Producto $joya): TextInput
    {
        return self::pesos('costo')->label('Costo')->live(onBlur: true)
            ->afterStateUpdated(function (Set $set, mixed $state) use ($joya) {
                if (($costo = leerPesos((string) $state)) !== null) {
                    $set('precio', Precios::venta($costo, $joya->ganancia()));
                }
            });
    }

    /** Solo imágenes de mapa de bits: un SVG subido podría traer código. */
    public static function imagen(string $campo, string $carpeta, int $ancho = 1600): FileUpload
    {
        return FileUpload::make($campo)->disk(config('filesystems.medios'))->visibility('public')->directory($carpeta)
            ->image() // va antes: por sí sola admite cualquier image/*, incluido SVG
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(8192)
            ->automaticallyResizeImagesMode('contain')->automaticallyResizeImagesToWidth((string) $ancho)
            ->automaticallyResizeImagesToHeight((string) (int) ($ancho * 1.25))->automaticallyUpscaleImagesWhenResizing(false);
    }

    /** Ícono de sí o no que se cambia al presionarlo, sin entrar a editar. */
    public static function icono(string $campo): IconColumn
    {
        return IconColumn::make($campo)->boolean()->falseColor('gray')
            ->tooltip(fn (Model $record) => self::puedeAlternar($record) ? ($record->$campo ? 'Presiona para desactivar' : 'Presiona para activar') : null)
            ->action(Action::make("alternar_{$campo}")->authorize(fn (Model $record) => self::puedeAlternar($record))
                ->action(fn (Model $record) => $record->update([$campo => ! $record->$campo])));
    }

    private static function puedeAlternar(Model $registro): bool
    {
        return Gate::allows($registro instanceof User ? 'desactivar' : 'update', $registro);
    }

    public static function video(string $campo, string $carpeta): FileUpload
    {
        return FileUpload::make($campo)->disk(config('filesystems.medios'))->visibility('public')->directory($carpeta)
            ->acceptedFileTypes(['video/mp4', 'video/webm'])->maxSize(102400)
            ->validationMessages(['mimetypes' => 'El video debe ser MP4 o WebM.'])
            ->helperText('MP4 o WebM, hasta 100 MB. Los videos .MOV del iPhone no se ven en todos los celulares: envíatelo por WhatsApp y sube el que guardes desde el chat.');
    }
}
