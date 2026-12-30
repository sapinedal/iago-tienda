<?php

namespace Tests\Feature;

use App\Filament\Auth\Acceso;
use App\Filament\Resources\Pedidos\Pages\ListPedidos;
use App\Filament\Resources\Usuarios\Pages\ListUsuarios;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class SeguridadTest extends TestCase
{
    public function test_sin_sesion_ninguna_pagina_del_panel_se_abre(): void
    {
        $paginas = collect(Route::getRoutes())->filter(fn ($r) => in_array('GET', $r->methods(), true) && str_starts_with($r->uri(), 'admin') && $r->uri() !== 'admin/login');
        $this->assertGreaterThan(15, $paginas->count());
        foreach ($paginas as $ruta) {
            $this->get('/'.str_replace('{record}', '1', $ruta->uri()))->assertRedirect('/admin/login');
        }
    }

    public function test_un_usuario_desactivado_sale_del_panel_aunque_tenga_la_sesion_abierta(): void
    {
        $admin = User::factory()->create();
        $vendedor = User::factory()->create(['rol' => 'vendedor']);
        $this->actingAs($vendedor)->get('/admin/pedidos')->assertOk();
        $vendedor->update(['activo' => false]);
        $this->actingAs($vendedor->fresh())->get('/admin/pedidos')->assertForbidden();
    }

    public function test_el_vendedor_no_entra_a_lo_de_la_administracion(): void
    {
        User::factory()->create();
        $this->actingAs(User::factory()->create(['rol' => 'vendedor']));
        foreach (['ajustes', 'usuarios', 'usuarios/crear', 'insumos', 'calculadora', 'productos/crear', 'cupones/crear'] as $pagina) {
            $this->get('/admin/'.$pagina)->assertForbidden();
        }
        Livewire::test(ListPedidos::class)->assertOk();
    }

    public function test_se_bloquea_el_acceso_tras_muchos_intentos_fallidos(): void
    {
        $u = User::factory()->create(['password' => 'clave-correcta-1']);
        for ($i = 0; $i < 15; $i++) {
            RateLimiter::hit('acceso-fallido:127.0.0.1', 3600);
        }
        Livewire::test(Acceso::class)->fillForm(['email' => $u->email, 'password' => 'clave-correcta-1'])->call('authenticate')->assertNotified('Demasiados intentos fallidos');
        $this->assertGuest();

        RateLimiter::clear('acceso-fallido:127.0.0.1');
        Livewire::test(Acceso::class)->fillForm(['email' => $u->email, 'password' => 'equivocada'])->call('authenticate')->assertHasFormErrors(['email']);
        $this->assertSame(1, RateLimiter::attempts('acceso-fallido:127.0.0.1'));
        Livewire::test(Acceso::class)->fillForm(['email' => $u->email, 'password' => 'clave-correcta-1'])->call('authenticate');
        $this->assertAuthenticatedAs($u);
    }

    public function test_con_doble_verificacion_la_clave_sola_no_basta(): void
    {
        $app = Filament::getPanel('admin')->getMultiFactorAuthenticationProviders()['app'];
        $u = User::factory()->create(['password' => 'clave-correcta-1']);
        $u->saveAppAuthenticationSecret($secreto = $app->generateSecret());

        $acceso = Livewire::test(Acceso::class)->fillForm(['email' => $u->email, 'password' => 'clave-correcta-1'])->call('authenticate');
        $this->assertGuest();
        $acceso->fillForm(['app' => ['code' => $app->getCurrentCode($u, $secreto)]], 'multiFactorChallengeForm')->call('authenticate');
        $this->assertAuthenticatedAs($u);
    }

    public function test_la_administracion_quita_la_doble_verificacion_de_quien_perdio_el_celular(): void
    {
        $this->actingAs(User::factory()->create());
        $otro = User::factory()->create(['rol' => 'vendedor']);
        $otro->saveAppAuthenticationSecret('SECRETO');
        Livewire::test(ListUsuarios::class)->callAction(TestAction::make('quitar_verificacion')->table($otro));
        $this->assertNull($otro->fresh()->getAppAuthenticationSecret());
    }

    public function test_el_panel_no_se_guarda_ni_aparece_en_buscadores(): void
    {
        $this->get('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringContainsString('no-store', $this->get('/admin/login')->headers->get('Cache-Control'));
        $this->get('/')->assertHeaderMissing('X-Robots-Tag');
    }
}
