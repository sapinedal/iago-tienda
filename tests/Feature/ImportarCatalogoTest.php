<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\Variante;
use App\Services\Precios;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportarCatalogoTest extends TestCase
{
    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->carpeta = storage_path('framework/testing/catalogo-'.uniqid());
        File::ensureDirectoryExists($this->carpeta.'/fotos');
        File::put($this->carpeta.'/fotos/a.jpg', UploadedFile::fake()->image('a.jpg')->getContent());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpeta);
        parent::tearDown();
    }

    private function importar(string ...$filas)
    {
        File::put($this->carpeta.'/productos.csv', "\xEF\xBB\xBFproducto;categoria;descripcion;nombre_opcion;material;opcion;precio;existencias;fotos\n".implode("\n", $filas));

        return $this->artisan('tienda:importar', ['carpeta' => $this->carpeta]);
    }

    public function test_crea_productos_ocultos_con_precio_y_foto(): void
    {
        $this->importar('Topos Bola;Topos;En par.;;Oro 18k;;$269.000;2;a.jpg')->assertSuccessful();

        $producto = Producto::sole();
        $this->assertFalse($producto->visible);
        $this->assertSame('Topos', $producto->categoria->nombre);
        $this->assertSame([269000, 2], [$producto->variantes->sole()->precio, $producto->variantes->sole()->existencias]);
        Storage::disk('public')->assertExists($producto->fotos->sole()->ruta);
    }

    public function test_repetir_actualiza_sin_duplicar_y_respeta_lo_cambiado_en_el_panel(): void
    {
        $this->importar('Topos Bola;Topos;Original;;;;269000;;a.jpg')->assertSuccessful();
        Producto::sole()->update(['visible' => true, 'descripcion' => 'Del panel']);
        Producto::sole()->variantes()->sole()->update(['existencias' => 4]);

        $this->importar('Topos Bola;Topos;;;Oro 18k;;280.000;;a.jpg')->assertSuccessful();

        $producto = Producto::sole();
        $this->assertTrue($producto->visible);
        $this->assertSame('Del panel', $producto->descripcion);
        $variante = $producto->variantes->sole();
        $this->assertSame(['Oro 18k', 280000, 4], [$variante->material, $variante->precio, $variante->existencias]);
        $this->assertCount(1, $producto->fotos);
    }

    public function test_no_reemplaza_un_precio_calculado_con_la_ganancia(): void
    {
        $this->importar('Topos Bola;Topos;;;Oro 18k;;269.000;;')->assertSuccessful();
        Precios::aplicarAlCatalogo(true);
        $this->importar('Topos Bola;Topos;;;Oro 18k;;269.000;;')->assertSuccessful();

        $this->assertSame([269000, 309350], [Variante::sole()->costo, Variante::sole()->precio]);
    }

    public function test_un_error_en_cualquier_fila_no_importa_nada(): void
    {
        $this->importar('Topos Bola;Topos;;;;;269.000;;a.jpg', 'Topos Alas;Topos;;;;;30,5;;')
            ->expectsOutputToContain('Fila 3: precio no válido: 30,5')->assertFailed();
        $this->importar('Topos Bola;Topos;;;;;;;../productos.csv')->assertFailed();

        $this->assertSame(0, Producto::count());
    }

    public function test_solo_fotos_reemplaza_la_imagen_sin_tocar_el_resto(): void
    {
        $this->importar('Topos Bola;Topos;Original;;Oro 18k;;269.000;;a.jpg')->assertSuccessful();
        $producto = Producto::sole();
        $producto->update(['descripcion' => 'Cambiada en el panel']);
        $ruta = $producto->fotos()->sole()->ruta;
        Storage::disk('public')->put($ruta, 'vieja');

        $this->artisan('tienda:importar', ['carpeta' => $this->carpeta, '--solo-fotos' => true])->assertSuccessful();

        $this->assertNotSame('vieja', Storage::disk('public')->get($ruta));
        $this->assertSame('Cambiada en el panel', $producto->fresh()->descripcion);
    }

    public function test_no_revive_un_producto_borrado(): void
    {
        $this->importar('Topos Bola;Topos;;;;;269000;;')->assertSuccessful();
        Producto::sole()->delete();

        $this->importar('Topos Bola;Topos;;;;;269000;;')->assertSuccessful();

        $this->assertSame(0, Producto::count());
    }

    public function test_el_catalogo_del_proyecto_es_valido(): void
    {
        $this->artisan('tienda:importar')->assertSuccessful();

        $this->assertSame(18, Producto::count());
    }
}
