<?php

namespace Tests\Feature;

use App\Filament\Pages\Calculadora;
use App\Filament\Resources\Componentes\Pages\ManageComponentes;
use App\Filament\Resources\Productos\Pages\EditProducto;
use App\Filament\Resources\Productos\Pages\ListProductos;
use App\Filament\Resources\Productos\RelationManagers\VariantesRelationManager;
use App\Models\Componente;
use App\Models\User;
use App\Services\Precios;
use App\Support\Ajustes;
use Livewire\Livewire;
use Tests\TestCase;

class PreciosTest extends TestCase
{
    public function test_la_calculadora_suma_balines_tejido_y_ganancia(): void
    {
        $this->actingAs($this->usuario());
        Livewire::test(ManageComponentes::class)->mountAction('create')
            ->set('mountedActions.0.data.nombre', 'Balín diamantado #3')->set('mountedActions.0.data.precio_paquete', '155.000')->set('mountedActions.0.data.unidades', 10)
            ->callMountedAction()->assertHasNoFormErrors();
        $tres = Componente::sole();
        $cinco = Componente::create(['nombre' => 'Balín diamantado #5', 'precio_paquete' => 359000, 'unidades' => 10]);
        $this->assertSame(15500, $tres->costo());

        $pagina = Livewire::test(Calculadora::class)->set('cantidades', [$tres->id => 10, $cinco->id => 2])->set('tejido', 50000);

        $this->assertSame(['materiales' => 226800, 'tejido' => 50000, 'costo' => 276800, 'ganancia' => 41520, 'precio' => 318320], $pagina->instance()->resultado());
        $pagina->assertSee('$318.320')->assertSee('$346.000')->set('tejido', 0)->assertSee('$260.820');
        $pagina->set('cantidades', [$tres->id => -4, 999 => 5, 'x' => 'y'])->set('tejido', 'abc')->set('porcentaje', null);
        $this->assertSame(0, $pagina->instance()->resultado()['precio']);
    }

    public function test_un_paquete_que_no_divide_exacto_se_redondea_hacia_arriba(): void
    {
        $c = new Componente(['precio_paquete' => 100, 'unidades' => 3]);
        $this->assertSame([34, 67, 100], [$c->costo(), $c->costo(2), $c->costo(3)]);

        app(Ajustes::class)->guardar(['precio_redondeo' => 1000]);
        $this->assertSame(179000, Precios::venta(155000));
    }

    public function test_aplicar_ganancia_toma_el_precio_como_costo_una_sola_vez(): void
    {
        $v = $this->variante(440000);
        $v->update(['precio_anterior' => 450000]);
        $this->actingAs($this->usuario());

        Livewire::test(ListProductos::class)->callAction('ganancia');
        Livewire::test(ListProductos::class)->callAction('ganancia');

        $v->refresh();
        $this->assertSame([440000, 506000, null], [$v->costo, $v->precio, $v->precio_anterior]);
        $this->get('/joyas/'.$v->producto->slug)->assertOk()->assertSee('$506.000')->assertDontSee('440');
    }

    public function test_escribir_el_costo_en_la_tabla_calcula_el_precio(): void
    {
        $v = $this->variante(100000);
        $this->actingAs($this->usuario());

        Livewire::test(VariantesRelationManager::class, ['ownerRecord' => $v->producto, 'pageClass' => EditProducto::class])
            ->call('updateTableColumnState', 'costo', (string) $v->id, '200.000');

        $this->assertSame([200000, 230000], [$v->fresh()->costo, $v->fresh()->precio]);
    }

    public function test_los_costos_son_solo_de_la_administracion(): void
    {
        $this->actingAs($this->usuario());
        foreach (['/admin/calculadora', '/admin/insumos'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs(User::factory()->create(['rol' => 'vendedor', 'activo' => true]));
        foreach (['/admin/calculadora', '/admin/insumos'] as $url) {
            $this->get($url)->assertForbidden();
        }
        Livewire::test(ListProductos::class)->assertActionHidden('ganancia');
    }

    public function test_cada_categoria_puede_tener_su_ganancia(): void
    {
        $manilla = $this->variante(100000, categoria: 'Manillas');
        $topo = $this->variante(100000, categoria: 'Topos');
        $manilla->producto->categoria->update(['ganancia' => 35]);
        $this->actingAs($this->usuario());

        Livewire::test(ListProductos::class)->callAction('ganancia');
        $this->assertSame([135000, 115000], [$manilla->fresh()->precio, $topo->fresh()->precio]);

        Livewire::test(VariantesRelationManager::class, ['ownerRecord' => $manilla->producto->fresh(), 'pageClass' => EditProducto::class])
            ->call('updateTableColumnState', 'costo', (string) $manilla->id, '200.000');
        $this->assertSame(270000, $manilla->fresh()->precio);
        Livewire::test(Calculadora::class)->assertSet('porcentaje', 35)->assertSee('Manillas');
    }
}
