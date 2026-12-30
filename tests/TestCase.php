<?php

namespace Tests;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\User;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function variante(?int $precio = 100000, ?int $existencias = null, string $categoria = 'Anillos', array $extra = []): Variante
    {
        $producto = Producto::create([
            'categoria_id' => Categoria::firstOrCreate(['slug' => Str::slug($categoria)], ['nombre' => $categoria])->id,
            'nombre' => 'Joya '.Str::random(4), 'slug' => Str::lower(Str::random(10)), 'nombre_opcion' => 'Talla',
        ]);

        return $producto->variantes()->create(['material' => 'Plata 925', 'opcion' => '7', 'precio' => $precio, 'existencias' => $existencias] + $extra);
    }

    protected function usuario(string $rol = 'admin'): User
    {
        User::factory()->create(); // la primera cuenta siempre queda como administradora

        return User::factory()->create(['rol' => $rol, 'activo' => true]);
    }

    protected function datosPedido(array $items, int $total, array $extra = []): array
    {
        return $extra + [
            'clave' => (string) Str::uuid(), 'items' => $items, 'total_visto' => $total, 'cupon' => null,
            'nombre' => 'Laura', 'telefono' => '300 123 4567', 'ciudad' => 'Medellín', 'nota' => null, 'acepta' => true, 'origen' => 'instagram',
        ];
    }
}
