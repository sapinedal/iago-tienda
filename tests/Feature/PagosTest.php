<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Filament\Resources\Pedidos\Pages\CreatePedido;
use App\Filament\Resources\Pedidos\Pages\ListPedidos;
use App\Filament\Resources\Pedidos\Pages\ViewPedido;
use App\Filament\Resources\Pedidos\RelationManagers\CuotasRelationManager;
use App\Filament\Resources\Pedidos\RelationManagers\PagosRelationManager;
use App\Filament\Widgets\Pagos\PagosRecibidos;
use App\Filament\Widgets\Pagos\PorCobrar;
use App\Mail\PagosProximos;
use App\Models\Pedido;
use App\Models\User;
use App\Services\MensajeWhatsApp;
use App\Support\Ajustes;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PagosTest extends TestCase
{
    private function pedidoACredito(int $total = 1000000, array $extra = []): Pedido
    {
        return Pedido::crearManual($extra + [
            'nombre' => 'Laura', 'telefono' => null, 'ciudad' => null, 'origen' => 'en persona', 'created_at' => now()->toDateTimeString(),
            'envio' => 0, 'estado' => 'confirmado', 'nota_interna' => null, 'forma_pago' => 'cuotas', 'cuotas' => 3, 'primera_fecha' => '2027-01-31',
            'items' => [['nombre' => 'Cadena', 'precio' => $total, 'cantidad' => 1]],
        ]);
    }

    public function test_venta_a_credito_desde_el_panel_con_abono_y_cuotas(): void
    {
        $this->travelTo('2026-12-30 10:00');
        $this->actingAs($this->usuario());

        Livewire::test(CreatePedido::class)
            ->fillForm(['nombre' => 'Laura', 'origen' => 'en persona', 'envio' => 0])
            ->set('data.items', ['a' => ['variante_id' => null, 'nombre' => 'Cadena', 'precio' => '1.100.000', 'cantidad' => 1]])
            ->set('data.forma_pago', 'cuotas')
            ->set('data.abono', '100.000')->set('data.cuotas', 3)->set('data.primera_fecha', '2027-01-31')
            ->call('create')->assertHasNoFormErrors();

        $p = Pedido::sole();
        $this->assertSame([EstadoPedido::Confirmado, 1000000], [$p->estado, $p->saldo()]);
        $this->assertSame([333333, 333333, 333334], $p->cuotas->pluck('valor')->all());
        $this->assertSame(['2027-01-31', '2027-02-28', '2027-03-31'], $p->cuotas->map(fn ($c) => $c->vence_en->toDateString())->all());
        $this->get("/admin/pedidos/{$p->id}")->assertOk()->assertSee('31/01/2027');
    }

    public function test_el_pedido_muestra_primero_lo_que_falta_y_no_llena_la_pantalla_de_datos_vacios(): void
    {
        $this->actingAs($this->usuario());
        $credito = $this->pedidoACredito(900000);
        $this->get("/admin/pedidos/{$credito->id}")->assertOk()
            ->assertSeeInOrder(['Por cobrar', '$900.000', 'Total', $credito->nombre])
            ->assertDontSee('Pagos recibidos')->assertDontSee('Nota del cliente')->assertDontSee('Quiere pagar con');

        $credito->registrarPago(900000, today()->toDateString());
        $credito->update(['nota' => 'Entregar en la tarde']);
        $this->get("/admin/pedidos/{$credito->id}")->assertOk()->assertSee('Fechas de pago')->assertSee('Pagos recibidos')->assertSee('Nota del cliente')
            ->assertSee('Entregar en la tarde')->assertDontSee('Por cobrar');
    }

    public function test_los_abonos_cubren_las_cuotas_en_orden_y_el_ultimo_deja_el_pedido_pagado(): void
    {
        $p = $this->pedidoACredito(900000);
        $this->actingAs($this->usuario('vendedor'));
        $ver = fn () => Livewire::test(ViewPedido::class, ['record' => $p->id]);

        $ver()->callAction('pago', ['valor' => 400000, 'pagado_en' => today()->toDateString(), 'medio' => 'Nequi'])->assertHasNoFormErrors();
        $this->assertSame([0, 200000, 300000], array_values($p->fresh()->faltaPorCuota()));
        $this->assertSame(2, $p->fresh()->proximaCuota()->numero);

        $ver()->callAction('pago', ['valor' => 500001, 'pagado_en' => today()->toDateString()])->assertHasFormErrors(['valor']);

        // Sin tocar el valor propuesto se registra el pago completo.
        $ver()->mountAction('pago')->callMountedAction()->assertHasNoFormErrors();
        $this->assertSame([EstadoPedido::Pagado, 0], [$p->fresh()->estado, $p->fresh()->saldo()]);
        $ver()->assertActionHidden('pago')->assertActionHidden('plan');
    }

    public function test_solo_la_administracion_borra_un_pago_y_el_saldo_vuelve(): void
    {
        $p = $this->pedidoACredito(900000);
        $p->registrarPago(900000, today()->toDateString());
        $tabla = fn () => Livewire::test(PagosRelationManager::class, ['ownerRecord' => $p->fresh(), 'pageClass' => ViewPedido::class]);
        $borrar = TestAction::make('borrarPago')->table($p->pagos()->sole());

        $this->actingAs($this->usuario());
        $vendedor = User::factory()->create(['rol' => 'vendedor', 'activo' => true]);
        $this->actingAs($vendedor);
        $tabla()->assertActionHidden($borrar);

        $this->actingAs(User::where('rol', 'admin')->first());
        $tabla()->callAction($borrar);
        $this->assertSame([EstadoPedido::Confirmado, 900000], [$p->fresh()->estado, $p->fresh()->saldo()]);
    }

    public function test_marcar_pagado_registra_el_saldo_y_una_sola_vez(): void
    {
        $p = $this->pedidoACredito(900000);
        $p->registrarPago(200000, today()->toDateString());
        $p->cambiarEstado(EstadoPedido::Pagado);
        $p->cambiarEstado(EstadoPedido::Enviado);
        $p->cambiarEstado(EstadoPedido::Pagado);

        $this->assertSame([200000, 700000], $p->pagos->pluck('valor')->all());
    }

    public function test_un_pedido_cancelado_no_recibe_pagos(): void
    {
        $p = $this->pedidoACredito();
        $p->cambiarEstado(EstadoPedido::Cancelado);

        $this->expectException(ValidationException::class);
        $p->registrarPago(1000, today()->toDateString());
    }

    public function test_el_plan_nuevo_reparte_solo_el_saldo_y_se_puede_mover_una_fecha(): void
    {
        $p = $this->pedidoACredito(900000);
        $p->registrarPago(300000, today()->toDateString());
        $this->actingAs($this->usuario());

        Livewire::test(ViewPedido::class, ['record' => $p->id])
            ->callAction('plan', ['cuotas' => 2, 'primera_fecha' => '2027-02-01', 'frecuencia' => 'quincenal'])->assertHasNoFormErrors();
        $p->refresh();
        $this->assertSame([300000, 300000], array_values($p->faltaPorCuota()));
        $this->assertSame('2027-02-16', $p->cuotas[1]->vence_en->toDateString());

        Livewire::test(CuotasRelationManager::class, ['ownerRecord' => $p, 'pageClass' => ViewPedido::class])
            ->callAction(TestAction::make('mover')->table($p->cuotas[0]), ['vence_en' => '2027-02-05'])->assertHasNoFormErrors();
        $this->assertSame('2027-02-05', $p->fresh()->cuotas[0]->vence_en->toDateString());
    }

    public function test_modulo_de_pagos_ordena_por_urgencia_y_registra_sin_abrir_el_pedido(): void
    {
        $sinFecha = $this->pedidoACredito(100000, ['forma_pago' => 'pendiente']);
        $lejos = $this->pedidoACredito(600000, ['cuotas' => 2, 'primera_fecha' => today()->subDays(5)->toDateString()]);
        $lejos->registrarPago(300000, today()->toDateString()); // la vencida ya está cubierta: ahora cuenta la siguiente
        $vencido = $this->pedidoACredito(200000, ['cuotas' => 1, 'primera_fecha' => today()->subDay()->toDateString()]);
        $this->pedidoACredito(900000)->cambiarEstado(EstadoPedido::Cancelado);
        $this->actingAs($this->usuario('vendedor'));

        $this->get('/admin/pagos')->assertOk()->assertSee('$600.000')->assertSee('$200.000');
        Livewire::test(PorCobrar::class)->assertCanSeeTableRecords([$vencido, $lejos, $sinFecha], inOrder: true)->assertCountTableRecords(3)
            ->callAction(TestAction::make('pago')->table($vencido), ['medio' => 'Nequi'])->assertHasNoFormErrors()->assertCountTableRecords(2);
        $this->assertSame(EstadoPedido::Pagado, $vencido->fresh()->estado);
        Livewire::test(PagosRecibidos::class)->filterTable('medio', 'Nequi')->assertCanSeeTableRecords($vencido->pagos)->assertCountTableRecords(1);
    }

    public function test_el_panel_trae_lo_necesario_para_usarse_como_app(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('apple-touch-icon')->assertDontSee('app-barra"', false);
        $this->actingAs($this->usuario())->get('/admin')->assertSee('app-barra"', false)->assertSee('/admin/calculadora');
        $manifiesto = json_decode(file_get_contents(public_path('tienda/panel.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($manifiesto['icons'] as $icono) {
            $this->assertFileExists(public_path($icono['src']));
        }
    }

    public function test_filtro_de_saldo_por_cobrar(): void
    {
        $debe = $this->pedidoACredito();
        $debe->registrarPago(1000, today()->toDateString());
        $pago = $this->pedidoACredito(500000, ['forma_pago' => 'completo', 'estado' => 'pagado']);
        $this->actingAs($this->usuario());

        Livewire::test(ListPedidos::class)->filterTable('con_saldo')->assertCanSeeTableRecords([$debe])->assertCanNotSeeTableRecords([$pago]);
    }

    public function test_el_recordatorio_sale_al_acercarse_el_mismo_dia_y_cada_semana_sin_repetirse(): void
    {
        Mail::fake();
        app(Ajustes::class)->guardar(['recordatorio_correo' => 'avisos@iago.test', 'recordatorio_dias' => 3]);
        $this->pedidoACredito(1000000, ['cuotas' => 1, 'primera_fecha' => '2027-02-10']);
        $enviados = [];
        for ($dia = now()->parse('2027-02-05 09:00'); $dia->lte('2027-02-18'); $dia = $dia->copy()->addDay()) {
            $this->travelTo($dia);
            foreach ([1, 2] as $_) {
                $antes = Mail::sent(PagosProximos::class)->count();
                $this->artisan('pagos:recordar')->assertSuccessful();
                if (Mail::sent(PagosProximos::class)->count() > $antes) {
                    $enviados[] = $dia->toDateString();
                }
            }
        }

        $this->assertSame(['2027-02-07', '2027-02-10', '2027-02-17'], $enviados);
        Mail::assertSent(PagosProximos::class, fn ($m) => $m->hasTo('avisos@iago.test'));
    }

    public function test_no_se_recuerda_lo_pagado_ni_lo_cancelado_y_el_correo_escapa_el_nombre(): void
    {
        app(Ajustes::class)->guardar(['recordatorio_correo' => 'avisos@iago.test', 'recordatorio_dias' => 3]);
        $manana = ['cuotas' => 1, 'primera_fecha' => today()->addDay()->toDateString()];
        $this->pedidoACredito(100000, $manana)->registrarPago(100000, today()->toDateString());
        $this->pedidoACredito(200000, $manana)->cambiarEstado(EstadoPedido::Cancelado);
        $debe = $this->pedidoACredito(300000, ['nombre' => '<script>x</script>'] + $manana);
        $this->pedidoACredito(400000, $manana);

        Mail::fake();
        $this->artisan('pagos:recordar')->assertSuccessful();
        Mail::assertSent(PagosProximos::class, function (PagosProximos $m) use ($debe) {
            $html = $m->render();

            return $m->pagos->pluck('falta')->sort()->values()->all() === [300000, 400000]
                && str_contains($html, $debe->numero) && str_contains($html, '$300.000') && ! str_contains($html, '<script>x');
        });
    }

    public function test_si_el_correo_falla_se_reintenta(): void
    {
        app(Ajustes::class)->guardar(['recordatorio_correo' => 'avisos@iago.test']);
        $p = $this->pedidoACredito(100000, ['cuotas' => 1, 'primera_fecha' => today()->toDateString()]);
        Mail::shouldReceive('to->send')->once()->andThrow(new \RuntimeException('sin conexión'));

        try {
            $this->artisan('pagos:recordar')->run();
        } catch (\RuntimeException) {
        }

        $this->assertNull($p->cuotas()->sole()->recordada_en);
    }

    public function test_cobrar_por_whatsapp_lleva_solo_lo_vencido(): void
    {
        $this->travelTo('2027-03-01 10:00');
        $p = $this->pedidoACredito(900000, ['telefono' => '300 123 4567']); // vencen el 31/01 y el 28/02; falta la de marzo
        $p->registrarPago(100000, '2027-02-01');
        $alDia = $this->pedidoACredito(900000, ['telefono' => '300 123 4567', 'primera_fecha' => '2027-03-01']);
        $sinNumero = $this->pedidoACredito(900000);
        $this->actingAs($this->usuario('vendedor'));

        $this->assertSame([500000, 0], [$p->vencido(), $alDia->vencido()]);
        $url = MensajeWhatsApp::url('573001234567', MensajeWhatsApp::cobro($p));
        $this->assertStringContainsString('venció el 31/01/2027. El valor es $500.000.', rawurldecode($url));
        Livewire::test(PorCobrar::class)
            ->assertActionHasUrl(TestAction::make('cobrar')->table($p), $url)
            ->assertActionHidden(TestAction::make('cobrar')->table($alDia))
            ->assertActionDisabled(TestAction::make('cobrar')->table($sinNumero));
    }
}
