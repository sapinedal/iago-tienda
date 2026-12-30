<?php

namespace App\Filament\Pages;

use App\Filament\Support\Campos;
use App\Services\MensajeWhatsApp;
use App\Support\Ajustes;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class AjustesTienda extends Page
{
    protected static ?string $slug = 'ajustes';

    protected static ?string $title = 'Ajustes de la tienda';

    protected static ?string $navigationLabel = 'Ajustes';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.ajustes';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->esAdmin();
    }

    public function mount(): void
    {
        $this->form->fill(app(Ajustes::class)->todos());
    }

    public function form(Schema $schema): Schema
    {
        $texto = fn (string $c, string $l, int $max = 160) => TextInput::make($c)->label($l)->maxLength($max);
        $parrafo = fn (string $c, string $l, int $max = 1000) => Textarea::make($c)->label($l)->rows(3)->maxLength($max);
        $red = fn (string $c, string $l) => TextInput::make($c)->label($l)->url()->startsWith(['https://'])->maxLength(200)->placeholder('https://');
        $color = fn (string $c, string $l) => ColorPicker::make($c)->label($l)->required()->regex('/^#[0-9a-fA-F]{6}$/');

        return $schema->statePath('data')->components([
            Tabs::make()->persistTabInQueryString()->tabs([
                Tab::make('WhatsApp y pedidos')->schema([
                    TextInput::make('whatsapp')->label('Número de WhatsApp de la tienda')->placeholder('573001234567')->regex('/^\d{8,15}$/')
                        ->validationMessages(['regex' => 'Escribe solo números, con el indicativo del país. Ejemplo: 573001234567.'])
                        ->helperText('Con el indicativo del país y sin espacios ni signo +. Aquí llegan los pedidos.'),
                    TextInput::make('indicativo')->label('Indicativo del país')->required()->regex('/^\d{1,4}$/')
                        ->helperText('Se agrega a los celulares de 10 dígitos que escriben los clientes.'),
                    TextInput::make('prefijo_pedido')->label('Inicio del número de pedido')->required()->maxLength(10)->alphaDash()->helperText('IAGO produce IAGO-0001.'),
                    Textarea::make('mensaje_pedido')->label('Mensaje del pedido')->required()->rows(14)->maxLength(2000)
                        ->helperText('Se reemplazan: '.collect(MensajeWhatsApp::ETIQUETAS)->map(fn ($e) => '{'.$e.'}')->implode(' ').'. Una línea sin datos no se envía.'),
                    Section::make('Envíos')->columns(2)->schema([
                        Campos::pesos('envio_valor')->label('Valor del envío')->helperText('Vacío: se acuerda por WhatsApp.'),
                        Campos::pesos('envio_gratis_desde')->label('Envío gratis desde')->helperText('Vacío: no se ofrece.'),
                    ]),
                ]),
                Tab::make('Portada')->schema([
                    $texto('aviso', 'Aviso superior')->helperText('Franja sobre el menú. Vacío: no aparece.'),
                    $texto('portada_titulo', 'Título', 120)->required(),
                    $parrafo('portada_texto', 'Texto', 300),
                    $texto('portada_boton', 'Botón', 40)->required(),
                    Campos::imagen('portada_imagen', 'portada')->label('Imagen')->helperText('Va sobre fondo oscuro. Mejor un PNG vertical sin fondo.'),
                ]),
                Tab::make('Secciones')->schema([
                    $texto('piezas_titulo', 'Título del catálogo', 80)->required(),
                    Section::make('Cómo pedir')->collapsible()->schema([
                        Toggle::make('pasos_visible')->label('Mostrar'),
                        $texto('pasos_titulo', 'Título', 80),
                        Repeater::make('pasos')->maxItems(4)->columns(2)->addActionLabel('Agregar paso')->schema([
                            $texto('titulo', 'Título', 60)->required(), $texto('texto', 'Texto', 200)->required(),
                        ]),
                    ]),
                    Section::make('A tu medida')->collapsible()->schema([
                        Toggle::make('medida_visible')->label('Mostrar'),
                        $texto('medida_titulo', 'Título', 80), $parrafo('medida_texto', 'Texto'),
                        $texto('medida_boton', 'Botón', 60), $parrafo('medida_mensaje', 'Mensaje que se escribe en WhatsApp', 300),
                    ]),
                    Section::make('Historia')->collapsible()->schema([
                        Toggle::make('historia_visible')->label('Mostrar'),
                        $texto('historia_titulo', 'Título', 80), $parrafo('historia_texto', 'Texto', 2000), $texto('historia_frase', 'Frase destacada'),
                    ]),
                ]),
                Tab::make('Marca')->schema([
                    Section::make('Logo')->columns(2)->description('Si no subes uno, se usa el logo original de iago.')->schema([
                        Campos::imagen('logo', 'marca', 800)->label('Para fondo claro'),
                        Campos::imagen('logo_claro', 'marca', 800)->label('Para fondo oscuro'),
                    ]),
                    Section::make('Colores')->columns(5)->schema([
                        $color('color_tinta', 'Tinta'), $color('color_oro', 'Oro'), $color('color_oro_claro', 'Oro claro'), $color('color_marfil', 'Marfil'), $color('color_arena', 'Arena'),
                    ]),
                ]),
                Tab::make('Redes y Google')->schema([
                    $red('instagram', 'Instagram'), $red('facebook', 'Facebook'), $red('tiktok', 'TikTok'),
                    TextInput::make('correo')->email()->maxLength(190),
                    $texto('seo_titulo', 'Título en Google', 70)->required(),
                    $parrafo('seo_descripcion', 'Descripción en Google', 160),
                    Campos::imagen('seo_imagen', 'marca', 1200)->label('Imagen al compartir la tienda')->helperText('Horizontal, 1200 × 630.'),
                ]),
                Tab::make('Privacidad')->schema([
                    Textarea::make('privacidad')->label('Política de tratamiento de datos')->required()->rows(18)->maxLength(20000)
                        ->helperText('El cliente la acepta antes de enviar su pedido. Pide a un abogado que la revise.'),
                ]),
            ]),
        ]);
    }

    public function guardar(): void
    {
        abort_unless(static::canAccess(), 403);
        $datos = $this->form->getState();
        $datos['pasos'] = array_values($datos['pasos'] ?? []);
        app(Ajustes::class)->guardar($datos);
        Notification::make()->success()->title('Ajustes guardados')->send();
    }
}
