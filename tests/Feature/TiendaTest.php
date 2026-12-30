<?php

namespace Tests\Feature;

use App\Filament\Pages\AjustesTienda;
use App\Models\Evento;
use App\Support\Ajustes;
use Livewire\Livewire;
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

    public function test_la_joya_muestra_relacionadas_tallas_y_whatsapp(): void
    {
        app(Ajustes::class)->guardar(['whatsapp' => '573009998877']);
        $anillo = $this->variante()->producto;
        $otro = $this->variante()->producto;
        $oculto = $this->variante()->producto;
        $oculto->update(['visible' => false]);

        $this->get("/joyas/{$anillo->slug}")->assertOk()->assertSee('¿Cuál es mi talla?')->assertSee($otro->nombre)->assertDontSee($oculto->nombre)
            ->assertSee('class="flotante" href="https://wa.me/573009998877?text=', false)->assertDontSee('Garantía y cambios');
        $this->get('/')->assertSee('class="flotante"', false);
    }

    public function test_la_politica_muestra_los_datos_del_responsable_y_omite_los_que_faltan(): void
    {
        app(Ajustes::class)->guardar(['responsable_nombre' => 'Joyas <b>Prueba</b>', 'correo' => 'datos@example.com']);

        $this->get('/privacidad')->assertOk()->assertSee('Joyas &lt;b&gt;Prueba&lt;/b&gt;', false)->assertSee('datos@example.com')
            ->assertSee('Ley 1581 de 2012')->assertDontSee('Documento o NIT')->assertDontSee('{correo}')->assertDontSee('BORRADOR');
    }

    public function test_entrega_garantia_y_pagos_se_cambian_desde_los_ajustes(): void
    {
        $this->actingAs($this->usuario());
        Livewire::test(AjustesTienda::class)
            ->set('data.entregas', ['a' => ['zona' => 'Envigado', 'tiempo' => 'El mismo día']])
            ->set('data.medios_pago', ['a' => ['nombre' => 'Datáfono', 'detalle' => null]])
            ->set('data.garantia_corta', null)
            ->call('guardar')->assertHasNoFormErrors();

        $this->get('/')->assertSee('Envigado')->assertSee('Datáfono')->assertDontSee('Contraentrega')->assertDontSee('<h2>Garantía</h2>', false);
    }

    public function test_los_medios_de_pago_muestran_su_logo(): void
    {
        $this->get('/')->assertSee('tienda/img/bancos/nequi.svg')->assertSee('alt="Bancolombia"', false);

        app(Ajustes::class)->guardar(['bancos' => [['nombre' => 'Nequi', 'logo' => 'bancos/propio.png'], ['nombre' => 'Banco Nuevo', 'logo' => null]]]);
        $this->get('/')->assertSee('bancos/propio.png')->assertDontSee('tienda/img/bancos/nequi.svg')->assertSee('Banco Nuevo');
    }
}
