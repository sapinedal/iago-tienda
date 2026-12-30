<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Models\Cupon;
use App\Models\Pedido;
use App\Support\Ajustes;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PedidoTest extends TestCase
{
    private function item($v, int $n = 1): array
    {
        return ['variante_id' => $v->id, 'cantidad' => $n];
    }

    private function texto($respuesta): string
    {
        parse_str(parse_url($respuesta->json('whatsapp'), PHP_URL_QUERY), $q);

        return $q['text'];
    }

    public function test_guarda_el_pedido_y_arma_el_mensaje(): void
    {
        app(Ajustes::class)->guardar(['whatsapp' => '573009998877']);
        $a = $this->variante(320000);
        $b = $this->variante(null);

        $r = $this->postJson('/pedidos', $this->datosPedido([$this->item($a, 2), $this->item($b)], 640000, ['nota' => '{total} & regalo #1 😀']))->assertOk();

        $p = Pedido::sole();
        $this->assertSame('IAGO-'.str_pad($p->id, 4, '0', STR_PAD_LEFT), $r->json('numero'));
        $this->assertSame([640000, '573001234567', 'instagram', EstadoPedido::Iniciado], [$p->total, $p->telefono, $p->origen, $p->estado]);
        $this->assertStringStartsWith('https://wa.me/573009998877?text=', $r->json('whatsapp'));
        $m = $this->texto($r);
        $this->assertStringContainsString("2 × {$a->producto->nombre}, Plata 925, Talla: 7 — \$640.000", $m);
        $this->assertStringContainsString('Total: $640.000 + piezas a consultar', $m);
        $this->assertStringContainsString('Nota: {total} & regalo #1 😀', $m, 'lo que escribe el cliente no se interpreta');
        $this->assertStringNotContainsString('Descuento', $m);
        $this->assertStringNotContainsString('Subtotal', $m);
    }

    public function test_basta_con_el_nombre_y_el_whatsapp(): void
    {
        $r = $this->postJson('/pedidos', $this->datosPedido([$this->item($this->variante())], 100000, ['ciudad' => '']))->assertOk();
        $this->assertNull(Pedido::sole()->ciudad);
        $this->assertStringNotContainsString('Ciudad', $this->texto($r));
    }

    public function test_no_confia_en_el_total_del_navegador(): void
    {
        $v = $this->variante(100000);
        $this->postJson('/pedidos', $this->datosPedido([$this->item($v)], 1))->assertStatus(409)->assertJsonPath('carrito.total_numero', 100000);
        $this->assertSame(0, Pedido::count());
    }

    public function test_el_doble_clic_no_duplica(): void
    {
        $d = $this->datosPedido([$this->item($this->variante())], 100000);
        $uno = $this->postJson('/pedidos', $d)->assertOk()->json('numero');
        $this->assertSame($uno, $this->postJson('/pedidos', $d)->assertOk()->json('numero'));
        $this->assertSame(1, Pedido::count());
    }

    public function test_exige_datos_y_consentimiento(): void
    {
        $i = [$this->item($this->variante())];
        foreach (['acepta' => false, 'nombre' => '', 'telefono' => '123'] as $campo => $malo) {
            $this->postJson('/pedidos', $this->datosPedido($i, 100000, [$campo => $malo]))->assertUnprocessable()->assertJsonValidationErrors($campo);
        }
    }

    public function test_quita_piezas_ocultas_y_limita_a_las_existencias(): void
    {
        $oculta = $this->variante();
        $oculta->producto->update(['visible' => false]);
        $pocas = $this->variante(50000, 2);

        $this->postJson('/carrito', ['items' => [$this->item($oculta), $this->item($pocas, 5), ['variante_id' => 999999, 'cantidad' => 1]]])
            ->assertOk()->assertJsonCount(1, 'lineas')->assertJsonPath('lineas.0.cantidad', 2)
            ->assertJsonPath('total_numero', 100000)->assertJsonCount(2, 'avisos');
    }

    public function test_confirmar_descuenta_y_cancelar_devuelve_existencias(): void
    {
        $v = $this->variante(100000, 3);
        $libre = $this->variante(100000);
        $this->postJson('/pedidos', $this->datosPedido([$this->item($v, 2), $this->item($libre)], 300000))->assertOk();
        $p = Pedido::sole();
        $this->assertSame(3, $v->fresh()->existencias, 'un pedido iniciado no reserva');

        $p->cambiarEstado(EstadoPedido::Confirmado);
        $p->cambiarEstado(EstadoPedido::Pagado);
        $this->assertSame(1, $v->fresh()->existencias, 'se descuenta una sola vez');

        $p->cambiarEstado(EstadoPedido::Cancelado);
        $p->cambiarEstado(EstadoPedido::Iniciado);
        $this->assertSame(3, $v->fresh()->existencias);
        $this->assertNull($libre->fresh()->existencias);
    }

    public function test_no_confirma_sin_existencias_y_no_deja_nada_a_medias(): void
    {
        $a = $this->variante(100000, 5);
        $b = $this->variante(100000, 1);
        $this->postJson('/pedidos', $this->datosPedido([$this->item($a), $this->item($b)], 200000))->assertOk();
        $b->update(['existencias' => 0]);
        $p = Pedido::sole();
        try {
            $p->cambiarEstado(EstadoPedido::Confirmado);
            $this->fail('debía rechazarse');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('No alcanzan las existencias', $e->getMessage());
        }
        $this->assertSame([5, EstadoPedido::Iniciado], [$a->fresh()->existencias, $p->fresh()->estado]);
    }

    public function test_envio_fijo_y_gratis_desde(): void
    {
        app(Ajustes::class)->guardar(['envio_valor' => 15000, 'envio_gratis_desde' => 200000]);
        $v = $this->variante(100000);
        $this->postJson('/carrito', ['items' => [$this->item($v)]])->assertJsonPath('total_numero', 115000);
        $this->postJson('/carrito', ['items' => [$this->item($v, 2)]])->assertJsonPath('total_numero', 200000)->assertJsonPath('envio', 'Gratis');
    }

    public function test_acordar_valores_y_quitar_cupon_recalculan(): void
    {
        app(Ajustes::class)->guardar(['envio_valor' => 12000]);
        Cupon::create(['codigo' => 'GRATIS', 'tipo' => 'envio']);
        $a = $this->variante(100000);
        $b = $this->variante(null);
        $this->postJson('/pedidos', $this->datosPedido([$this->item($a), $this->item($b, 2)], 100000, ['cupon' => 'GRATIS']))->assertOk();
        $p = Pedido::sole();
        $p->quitarCupon();
        $this->assertSame([12000, 112000, false], [$p->envio, $p->total, $p->envio_gratis]);
        $p->acordarValores([$p->items[1]->id => 50000], 20000);
        $this->assertSame([200000, 220000], [$p->subtotal, $p->total]);
        $this->assertFalse($p->porConsultar());
    }

    public function test_la_forma_de_pago_elegida_llega_al_mensaje_y_solo_se_aceptan_las_de_la_tienda(): void
    {
        $item = $this->item($this->variante());
        $r = $this->postJson('/pedidos', $this->datosPedido([$item], 100000, ['medio_pago' => 'Contraentrega']))->assertOk();
        $this->assertSame('Contraentrega', Pedido::sole()->medio_pago);
        $this->assertStringContainsString('Pago: Contraentrega', $this->texto($r));

        $this->postJson('/pedidos', $this->datosPedido([$item], 100000, ['medio_pago' => 'Crédito']))->assertJsonValidationErrorFor('medio_pago');
    }
}
