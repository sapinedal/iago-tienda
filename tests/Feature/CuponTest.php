<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Models\Cupon;
use App\Models\Pedido;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CuponTest extends TestCase
{
    private function cotizar(array $variantes, string $codigo)
    {
        return $this->postJson('/carrito', ['cupon' => $codigo, 'items' => array_map(fn ($v) => ['variante_id' => $v->id, 'cantidad' => 1], $variantes)])->assertOk();
    }

    public function test_porcentaje_con_tope_y_sin_importar_mayusculas(): void
    {
        Cupon::create(['codigo' => 'mama10', 'tipo' => 'porcentaje', 'valor' => 10, 'descuento_maximo' => 15000]);
        $this->cotizar([$this->variante(99999)], ' Mama10 ')->assertJsonPath('total_numero', 90000)->assertJsonPath('cupon.codigo', 'MAMA10');
        $this->cotizar([$this->variante(500000)], 'MAMA10')->assertJsonPath('total_numero', 485000);
    }

    public function test_valor_fijo_nunca_supera_la_compra(): void
    {
        Cupon::create(['codigo' => 'FIJO', 'tipo' => 'valor', 'valor' => 80000]);
        $this->cotizar([$this->variante(50000)], 'FIJO')->assertJsonPath('total_numero', 0);
    }

    public function test_solo_descuenta_las_piezas_cubiertas(): void
    {
        $anillo = $this->variante(100000);
        $arete = $this->variante(200000, null, 'Aretes');
        $otro = $this->variante(300000, null, 'Colgantes');
        $c = Cupon::create(['codigo' => 'ANILLOS', 'tipo' => 'porcentaje', 'valor' => 50]);
        $c->categorias()->attach($anillo->producto->categoria_id);
        $c->productos()->attach($arete->producto_id);

        $this->cotizar([$anillo, $arete, $otro], 'ANILLOS')->assertJsonPath('total_numero', 450000);
        $this->cotizar([$otro], 'ANILLOS')->assertJsonPath('cupon', null)->assertJsonPath('total_numero', 300000)
            ->assertJsonPath('cupon_error', 'Ese cupón no aplica a las piezas de tu pedido.');
    }

    public function test_rechaza_los_que_no_sirven(): void
    {
        $v = $this->variante(100000);
        $casos = [
            'NOEXISTE' => null,
            'APAGADO' => ['activo' => false],
            'FUTURO' => ['inicia_en' => now()->addDay()],
            'VENCIDO' => ['vence_en' => now()->subMinute()],
            'MINIMA' => ['compra_minima' => 100001],
        ];
        foreach ($casos as $codigo => $extra) {
            if ($extra !== null) {
                Cupon::create(['codigo' => $codigo, 'tipo' => 'valor', 'valor' => 1000] + $extra);
            }
            $r = $this->cotizar([$v], $codigo)->assertJsonPath('total_numero', 100000);
            $this->assertNotNull($r->json('cupon_error'), $codigo);
        }
    }

    public function test_limites_cuentan_solo_pedidos_confirmados(): void
    {
        Cupon::create(['codigo' => 'UNO', 'tipo' => 'valor', 'valor' => 10000, 'limite_usos' => 1]);
        $v = $this->variante(100000);
        $items = [['variante_id' => $v->id, 'cantidad' => 1]];
        foreach (['3001111111', '3002222222'] as $tel) {
            $this->postJson('/pedidos', $this->datosPedido($items, 90000, ['cupon' => 'UNO', 'telefono' => $tel]))->assertOk();
        }
        [$a, $b] = Pedido::orderBy('id')->get()->all();
        $a->cambiarEstado(EstadoPedido::Confirmado);
        $this->cotizar([$v], 'UNO')->assertJsonPath('cupon_error', 'Ese cupón ya completó sus usos.');

        $this->expectException(ValidationException::class);
        $b->cambiarEstado(EstadoPedido::Confirmado);
    }

    public function test_limite_por_cliente_reconoce_el_telefono(): void
    {
        Cupon::create(['codigo' => 'NUEVO', 'tipo' => 'valor', 'valor' => 10000, 'limite_por_cliente' => 1]);
        $items = [['variante_id' => $this->variante(100000)->id, 'cantidad' => 1]];
        $this->postJson('/pedidos', $this->datosPedido($items, 90000, ['cupon' => 'NUEVO']))->assertOk();
        Pedido::sole()->cambiarEstado(EstadoPedido::Confirmado);

        $this->postJson('/pedidos', $this->datosPedido($items, 90000, ['cupon' => 'NUEVO', 'telefono' => '+57 300-123-4567']))
            ->assertStatus(409)->assertJsonPath('carrito.total_numero', 100000);
        $this->postJson('/pedidos', $this->datosPedido($items, 90000, ['cupon' => 'NUEVO', 'telefono' => '3109999999']))->assertOk();
    }

    public function test_el_mensaje_lleva_el_cupon(): void
    {
        Cupon::create(['codigo' => 'MAMA10', 'tipo' => 'porcentaje', 'valor' => 10]);
        $r = $this->postJson('/pedidos', $this->datosPedido([['variante_id' => $this->variante(100000)->id, 'cantidad' => 1]], 90000, ['cupon' => 'MAMA10']))->assertOk();
        $m = rawurldecode($r->json('whatsapp'));
        foreach (['Subtotal: $100.000', 'Descuento: -$10.000 (cupón MAMA10)', 'Total: $90.000'] as $parte) {
            $this->assertStringContainsString($parte, $m);
        }
    }
}
