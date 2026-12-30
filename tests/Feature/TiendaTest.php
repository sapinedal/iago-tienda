<?php

namespace Tests\Feature;

use App\Models\Evento;
use App\Support\Ajustes;
use Tests\TestCase;

class TiendaTest extends TestCase
{
    private const NAVEGADOR = ['User-Agent' => 'Mozilla/5.0 (iPhone)'];

    public function test_muestra_catalogo_joya_y_filtros(): void
    {
        $anillo = $this->variante(100000);
        $arete = $this->variante(200000, 0, 'Aretes');
        $this->get('/')->assertOk()->assertSee($anillo->producto->nombre)->assertSee('$100.000')->assertSee('Agotada');
        $this->get('/?categoria=anillos')->assertSee($anillo->producto->nombre)->assertDontSee($arete->producto->nombre);
        $this->get('/?categoria=nada')->assertOk();
        $this->get('/joyas/'.$anillo->producto->slug)->assertOk()->assertSee('og:title', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee($anillo->producto->slug);
        $this->get('/privacidad')->assertOk();
        $anillo->producto->update(['visible' => false]);
        $this->get('/joyas/'.$anillo->producto->slug)->assertNotFound()->assertSee('Esta página ya no está');
    }

    public function test_los_textos_no_inyectan_html(): void
    {
        $v = $this->variante();
        $v->update(['material' => '</script><script>alert(1)</script>']);
        $v->producto->update(['descripcion' => '<img src=x onerror=alert(1)>']);
        $this->get('/joyas/'.$v->producto->slug)->assertOk()->assertDontSee('<script>alert(1)', false)->assertDontSee('<img src=x', false);
    }

    public function test_los_ajustes_cambian_la_tienda(): void
    {
        app(Ajustes::class)->guardar(['portada_titulo' => 'Hola Medellín', 'historia_visible' => false, 'color_oro' => '#123456', 'ajena' => 'x']);
        $this->get('/')->assertSee('Hola Medellín')->assertSee('#123456', false)->assertDontSee('id="historia"', false);
        $this->assertDatabaseMissing('ajustes', ['clave' => 'ajena']);
    }

    public function test_cuenta_clics_y_personas(): void
    {
        $id = $this->variante()->producto_id;
        foreach ([1, 2] as $_) {
            $this->postJson('/eventos', ['tipo' => 'clic', 'producto_id' => $id, 'origen' => 'Instagram'], self::NAVEGADOR)->assertNoContent();
        }
        $this->assertSame([2, 1], [Evento::where('origen', 'instagram')->count(), Evento::distinct()->count('visitante')]);

        $this->postJson('/eventos', ['tipo' => 'clic', 'producto_id' => $id], ['User-Agent' => 'Googlebot/2.1']);
        $this->postJson('/eventos', ['tipo' => 'clic', 'producto_id' => 999999], self::NAVEGADOR)->assertNoContent();
        $this->postJson('/eventos', ['tipo' => 'otro'], self::NAVEGADOR)->assertUnprocessable();
        $this->actingAs($this->usuario())->postJson('/eventos', ['tipo' => 'clic', 'producto_id' => $id], self::NAVEGADOR);
        $this->app['auth']->forgetGuards();
        $this->postJson('/eventos', ['tipo' => 'clic', 'producto_id' => null], self::NAVEGADOR)->assertUnprocessable();
        $this->assertSame(2, Evento::count(), 'ni robots, ni piezas inexistentes, ni el equipo');
        $this->postJson('/eventos', ['tipo' => 'visita', 'producto_id' => null], self::NAVEGADOR)->assertNoContent();
        $this->assertSame(1, Evento::where('tipo', 'visita')->count(), 'la portada también cuenta');
    }
}
