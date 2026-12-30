<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Filament\Pages\AjustesTienda;
use App\Filament\Resources\Categorias\Pages\ManageCategorias;
use App\Filament\Resources\Colecciones\Pages\ManageColecciones;
use App\Filament\Resources\Cupones\Pages\CreateCupon;
use App\Filament\Resources\Cupones\Pages\EditCupon;
use App\Filament\Resources\Cupones\Pages\ListCupones;
use App\Filament\Resources\Pedidos\Pages\CreatePedido;
use App\Filament\Resources\Pedidos\Pages\ListPedidos;
use App\Filament\Resources\Pedidos\Pages\ViewPedido;
use App\Filament\Resources\Productos\Pages\CreateProducto;
use App\Filament\Resources\Productos\Pages\EditProducto;
use App\Filament\Resources\Productos\Pages\ListProductos;
use App\Filament\Resources\Productos\RelationManagers\FotosRelationManager;
use App\Filament\Resources\Productos\RelationManagers\VariantesRelationManager;
use App\Filament\Resources\Usuarios\Pages\CreateUsuario;
use App\Filament\Resources\Usuarios\Pages\ListUsuarios;
use App\Filament\Widgets\Cifras;
use App\Filament\Widgets\ClicsPorDia;
use App\Filament\Widgets\JoyasMasVistas;
use App\Filament\Widgets\Origenes;
use App\Filament\Widgets\RendimientoCupones;
use App\Models\Categoria;
use App\Models\Coleccion;
use App\Models\Cupon;
use App\Models\Evento;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use App\Support\Ajustes;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PanelTest extends TestCase
{
    private function pedido(): Pedido
    {
        $v = $this->variante(100000, 5);
        $this->postJson('/pedidos', $this->datosPedido([['variante_id' => $v->id, 'cantidad' => 1]], 100000))->assertOk();

        return Pedido::latest('id')->first();
    }

    public function test_acceso_segun_rol(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $p = $this->pedido();
        $todas = ['/admin', '/admin/pedidos', "/admin/pedidos/{$p->id}", '/admin/productos', '/admin/categorias', '/admin/colecciones', '/admin/cupones'];
        $soloAdmin = ['/admin/ajustes', '/admin/usuarios', '/admin/usuarios/crear', '/admin/productos/crear', '/admin/productos/'.Producto::first()->id.'/editar', '/admin/cupones/crear'];

        $this->actingAs($this->usuario());
        foreach ([...$todas, ...$soloAdmin] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs(User::factory()->create(['rol' => 'vendedor', 'activo' => true]));
        foreach ($todas as $url) {
            $this->get($url)->assertOk();
        }
        foreach ($soloAdmin as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['activo' => false]))->get('/admin')->assertForbidden();
    }

    public function test_crear_producto_combinaciones_y_fotos(): void
    {
        Storage::fake('public');
        $this->actingAs($this->usuario());
        $cat = Categoria::create(['nombre' => 'Anillos', 'slug' => 'anillos']);
        Livewire::test(CreateProducto::class)->fillForm(['nombre' => 'Anillo Raíz', 'slug' => 'anillo-raiz', 'categoria_id' => $cat->id, 'nombre_opcion' => 'Talla'])
            ->call('create')->assertHasNoFormErrors();
        $p = Producto::sole();
        $con = ['ownerRecord' => $p, 'pageClass' => EditProducto::class];

        Livewire::test(VariantesRelationManager::class, $con)->callAction(TestAction::make('generar')->table(), [
            'materiales' => [['material' => 'Oro 18k', 'precio' => 900000, 'existencias' => null], ['material' => 'Plata 925', 'precio' => null, 'existencias' => 2]],
            'opciones' => ['6', '7'],
        ])->assertHasNoFormErrors();
        $this->assertSame(4, $p->variantes()->count());

        $sin = fn () => Livewire::test(VariantesRelationManager::class, $con);
        $sin()->callAction(TestAction::make('create')->table(), ['material' => 'Oro 18k', 'opcion' => '7'])->assertHasFormErrors(['material']);
        $sin()->callAction(TestAction::make('create')->table(), ['material' => 'Oro 18k', 'opcion' => '8', 'precio' => 5000])->assertHasNoFormErrors();
        $sin()->call('updateTableColumnState', 'precio', (string) $p->variantes()->first()->id, '950000');
        $this->assertSame(950000, $p->variantes()->first()->precio);

        Livewire::test(FotosRelationManager::class, $con)
            ->callAction(TestAction::make('subir')->table(), ['rutas' => [UploadedFile::fake()->image('a.jpg', 800, 1000)], 'material' => 'Oro 18k'])->assertHasNoFormErrors();
        Storage::disk('public')->assertExists($p->fotos()->sole()->ruta);
        Livewire::test(FotosRelationManager::class, $con)
            ->callAction(TestAction::make('subir')->table(), ['rutas' => [UploadedFile::fake()->create('a.svg', 5, 'image/svg+xml')]])->assertHasFormErrors();
        $this->get('/joyas/anillo-raiz')->assertOk()->assertSee('$950.000');
    }

    /** set() deja el valor tal como llega del navegador, con los puntos. */
    public function test_los_precios_con_separador_de_miles_se_guardan_completos(): void
    {
        $this->actingAs($this->usuario());
        $v = $this->variante(100000);
        $tabla = fn () => Livewire::test(VariantesRelationManager::class, ['ownerRecord' => $v->producto, 'pageClass' => EditProducto::class]);
        $editar = fn (string $precio, string $anterior) => $tabla()->mountAction(TestAction::make('edit')->table($v))
            ->set('mountedActions.0.data.precio', $precio)->set('mountedActions.0.data.precio_anterior', $anterior)->callMountedAction();

        $editar('1.433.600', '1.500.000')->assertHasNoFormErrors();
        $this->assertSame([1433600, 1500000], [$v->fresh()->precio, $v->fresh()->precio_anterior]);
        $editar('900.000', '95.000')->assertHasFormErrors(['precio_anterior']);

        $tabla()->call('updateTableColumnState', 'precio', (string) $v->id, '440.000');
        $this->assertSame(440000, $v->fresh()->precio);
        $tabla()->call('updateTableColumnState', 'precio', (string) $v->id, '44.00');
        $this->assertSame(440000, $v->fresh()->precio);
        $tabla()->call('updateTableColumnState', 'precio', (string) $v->id, '');
        $this->assertNull($v->fresh()->precio);

        Livewire::test(AjustesTienda::class)->set('data.envio_valor', '12.000')->call('guardar')->assertHasNoFormErrors();
        $this->assertSame(12000, app(Ajustes::class)->get('envio_valor'));

        Livewire::test(CreateCupon::class)->fillForm(['codigo' => 'FIJO', 'tipo' => 'valor'])->set('data.valor', '20.000')->call('create')->assertHasNoFormErrors();
        $this->assertSame(20000, Cupon::sole()->valor);
    }

    public function test_los_iconos_de_las_tablas_guardan_y_respetan_los_permisos(): void
    {
        $producto = $this->variante()->producto;
        $producto->update(['visible' => false]);
        $cupon = Cupon::create(['codigo' => 'MAMA10', 'tipo' => 'porcentaje', 'valor' => 10]);
        $admin = $this->usuario();
        $casos = [
            [ListProductos::class, 'visible', $producto], [ListProductos::class, 'destacado', $producto],
            [ManageCategorias::class, 'visible', $producto->categoria], [ManageColecciones::class, 'visible', Coleccion::create(['nombre' => 'Raíz', 'slug' => 'raiz'])],
            [ListCupones::class, 'activo', $cupon], [ListUsuarios::class, 'activo', User::factory()->create(['rol' => 'vendedor', 'activo' => true])],
        ];
        $icono = fn (string $columna, $registro) => TestAction::make("alternar_{$columna}")->table($registro);

        $vendedor = User::factory()->create(['rol' => 'vendedor', 'activo' => true]);
        foreach ($casos as [$pagina, $columna, $registro]) {
            $antes = $registro->fresh()->$columna;
            if ($pagina !== ListUsuarios::class) {
                $this->actingAs($vendedor);
                Livewire::test($pagina)->assertActionHidden($icono($columna, $registro));
            }
            $this->actingAs($admin);
            Livewire::test($pagina)->callAction($icono($columna, $registro));
            $this->assertSame(! $antes, $registro->fresh()->$columna, "No se guardó {$columna} en {$pagina}");
        }

        Livewire::test(ListUsuarios::class)->assertActionHidden($icono('activo', $admin));
    }

    public function test_cupones_desde_el_panel(): void
    {
        $this->actingAs($this->usuario());
        $v = $this->variante(200000);
        Livewire::test(CreateCupon::class)->fillForm(['codigo' => 'mama 10', 'tipo' => 'porcentaje', 'valor' => 10])->call('create')->assertHasNoFormErrors();
        $this->postJson('/carrito', ['items' => [['variante_id' => $v->id, 'cantidad' => 1]], 'cupon' => 'MAMA10'])->assertJsonPath('total_numero', 180000);
        Livewire::test(CreateCupon::class)->fillForm(['codigo' => 'MAMA10', 'tipo' => 'porcentaje', 'valor' => 10])->call('create')->assertHasFormErrors(['codigo']);
        Livewire::test(CreateCupon::class)->fillForm(['codigo' => 'X', 'tipo' => 'porcentaje', 'valor' => 101])->call('create')->assertHasFormErrors(['valor']);
        Livewire::test(CreateCupon::class)->fillForm(['codigo' => 'ENVIO', 'tipo' => 'envio'])->call('create')->assertHasNoFormErrors();
        Livewire::test(EditCupon::class, ['record' => Cupon::firstWhere('codigo', 'MAMA10')->id])->fillForm(['valor' => 20, 'productos' => [$v->producto_id]])->call('save')->assertHasNoFormErrors();
        $this->postJson('/carrito', ['items' => [['variante_id' => $v->id, 'cantidad' => 1]], 'cupon' => 'MAMA10'])->assertJsonPath('total_numero', 160000);
    }

    private function pedidoManual(array $items, array $extra = [])
    {
        $prueba = Livewire::test(CreatePedido::class)->fillForm($extra + ['nombre' => 'Laura', 'estado' => 'pagado', 'origen' => 'en persona', 'envio' => 0]);

        return $prueba->set('data.items', $items)->call('create');
    }

    public function test_pedido_manual_suma_como_venta_y_resta_existencias(): void
    {
        $v = $this->variante(100000, 3);
        $v->producto->update(['visible' => false]);
        $this->actingAs($this->usuario('vendedor'));

        $this->pedidoManual([
            'a' => ['variante_id' => $v->id, 'precio' => '90.000', 'cantidad' => 2],
            'b' => ['variante_id' => null, 'nombre' => 'Dije a medida', 'material' => 'Oro 18k', 'precio' => '1.250.000', 'cantidad' => 1],
        ], ['created_at' => now()->subDays(2)->format('Y-m-d H:i'), 'telefono' => '300 123 4567'])->assertHasNoFormErrors();

        $p = Pedido::with('items')->sole();
        $this->assertSame([1430000, EstadoPedido::Pagado, '573001234567', now()->subDays(2)->toDateString()], [$p->total, $p->estado, $p->telefono, $p->created_at->toDateString()]);
        $this->assertSame(['Talla: 7', ''], $p->items->pluck('opcion')->all());
        $this->assertSame(1, $v->fresh()->existencias);
        $this->get("/admin/pedidos/{$p->id}")->assertOk()->assertSee('Dije a medida');
    }

    public function test_pedido_manual_sin_existencias_no_guarda_nada(): void
    {
        $v = $this->variante(100000, 1);
        $this->actingAs($this->usuario());

        $this->pedidoManual(['a' => ['variante_id' => $v->id, 'precio' => '100.000', 'cantidad' => 2]])->assertHasErrors(['data.estado']);

        $this->assertSame([0, 1], [Pedido::count(), $v->fresh()->existencias]);
    }

    public function test_pedido_manual_acepta_un_cliente_sin_telefono_ni_ciudad(): void
    {
        $this->actingAs($this->usuario());

        $this->pedidoManual(['a' => ['variante_id' => null, 'nombre' => 'Cadena', 'precio' => '500.000', 'cantidad' => 1]])->assertHasNoFormErrors();
        $this->pedidoManual(['a' => ['variante_id' => null, 'nombre' => '', 'precio' => '', 'cantidad' => 1]])->assertHasFormErrors(['items.a.nombre', 'items.a.precio']);

        $p = Pedido::sole();
        $this->assertNull($p->telefono);
        $this->get("/admin/pedidos/{$p->id}")->assertOk()->assertSee('Sin número');
    }

    public function test_gestion_del_pedido(): void
    {
        $p = $this->pedido();
        $this->actingAs($this->usuario('vendedor'));
        $pagina = fn () => Livewire::test(ViewPedido::class, ['record' => $p->id]);
        $pagina()->callAction('valores', ['precios' => ['i'.$p->items[0]->id => 120000], 'envio' => 10000])->assertHasNoFormErrors();
        $this->assertSame(130000, $p->fresh()->total);
        $pagina()->callAction('confirmar');
        $this->assertSame(EstadoPedido::Confirmado, $p->fresh()->estado);
        $pagina()->callAction('estado', ['estado' => 'cancelado'])->assertHasNoFormErrors();
        $this->assertSame(EstadoPedido::Cancelado, $p->fresh()->estado);
        $pagina()->callAction('nota', ['nota_interna' => 'Llamar'])->assertHasNoFormErrors();
        $this->assertSame('Llamar', $p->fresh()->nota_interna);
        $pagina()->assertActionHidden('delete');
    }

    public function test_descarga_sin_formulas(): void
    {
        $p = $this->pedido();
        $p->update(['nombre' => '=1+1']);
        $this->actingAs($this->usuario());
        $r = Livewire::test(ListPedidos::class)->callAction('descargar')->assertFileDownloaded();
        $csv = base64_decode($r->effects['download']['content']);
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString($p->numero, $csv);
    }

    public function test_guardar_ajustes(): void
    {
        $this->actingAs($this->usuario());
        Livewire::test(AjustesTienda::class)->fillForm(['whatsapp' => '300 123'])->call('guardar')->assertHasFormErrors(['whatsapp']);
        Livewire::test(AjustesTienda::class)->fillForm(['whatsapp' => '573001112233', 'instagram' => 'javascript:alert(1)'])->call('guardar')->assertHasFormErrors(['instagram']);
        Livewire::test(AjustesTienda::class)->fillForm(['whatsapp' => '573001112233', 'portada_titulo' => 'Nuevo', 'envio_valor' => 9000])->call('guardar')->assertHasNoFormErrors();
        $this->app->forgetInstance(Ajustes::class);
        $this->assertCount(3, ajuste('pasos'));
        $this->get('/')->assertSee('Nuevo')->assertSee('wa.me/573001112233', false)->assertSee('Elige');
    }

    public function test_el_resumen_avisa_lo_pendiente(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Ana Ruiz']));
        $this->get('/admin')->assertSee(', Ana')->assertSee('Todo al día');
        $this->pedido();
        $this->get('/admin')->assertSee('1 pedido por confirmar')->assertDontSee('Todo al día');
    }

    public function test_estadisticas(): void
    {
        $p = $this->pedido();
        $id = $p->items[0]->producto_id;
        Cupon::create(['codigo' => 'A', 'tipo' => 'valor', 'valor' => 1]);
        foreach ([['clic', 'a', 0], ['clic', 'a', 0], ['clic', 'b', 3], ['agregado', 'a', 0], ['clic', 'c', 60]] as [$t, $v, $d]) {
            Evento::create(['tipo' => $t, 'producto_id' => $id, 'visitante' => $v, 'origen' => 'instagram', 'created_at' => now()->subDays($d)]);
        }
        $this->actingAs($this->usuario());
        $this->get('/admin')->assertOk()->assertSee('Falta el número de WhatsApp');
        foreach ([Cifras::class, ClicsPorDia::class, Origenes::class, RendimientoCupones::class] as $w) {
            Livewire::test($w)->assertOk();
        }
        $fila = fn (string $dias) => Livewire::test(JoyasMasVistas::class, ['pageFilters' => ['dias' => $dias]])->instance()->getTableRecords()->first();
        $this->assertSame([3, 2, 1, 1], [$fila('30')->clics, $fila('30')->personas, $fila('30')->agregados, $fila('30')->pedidos]);
        $this->assertSame([2, 4], [$fila('1')->clics, $fila('90')->clics]);
    }

    public function test_usuarios_y_categorias(): void
    {
        $this->actingAs($this->usuario());
        Livewire::test(CreateUsuario::class)->fillForm(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'corta', 'rol' => 'vendedor'])->call('create')->assertHasFormErrors(['password']);
        Livewire::test(CreateUsuario::class)->fillForm(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'una-clave-larga', 'rol' => 'vendedor'])->call('create')->assertHasNoFormErrors();
        $this->assertFalse(User::firstWhere('email', 'ana@example.com')->esAdmin());
        Livewire::test(ManageCategorias::class)->callAction('create', ['nombre' => 'Pulseras', 'slug' => 'pulseras'])->assertHasNoFormErrors();
        $this->assertDatabaseHas('categorias', ['slug' => 'pulseras', 'visible' => true]);
    }
}
