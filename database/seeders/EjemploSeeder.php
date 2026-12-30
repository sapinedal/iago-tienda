<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Piezas, precios e ilustraciones DE EJEMPLO. No hace nada si ya hay productos. */
class EjemploSeeder extends Seeder
{
    // categoría, nombre, descripción, nombre de la opción, valores, [material => precio]
    private const PIEZAS = [
        ['Anillos', 'Anillo Legado', 'Banda firme y una piedra central. La pieza que se entrega en un día importante y se queda en la familia.', 'Talla', ['5', '6', '7', '8', '9', '10', 'No sé mi talla'], ['Oro 18k' => 2450000, 'Plata 925' => 320000]],
        ['Colgantes', 'Colgante Estrella', 'El destello de nuestro logo, convertido en joya. Pequeño, con cadena fina.', 'Largo de cadena', ['40 cm', '45 cm', '50 cm'], ['Oro 18k' => 1380000, 'Plata 925' => 190000]],
        ['Aretes', 'Aretes Gota', 'Una gota pulida que se mueve con la luz. Se venden en par.', null, [''], ['Plata 925' => 210000, 'Oro 18k' => 1650000]],
        ['Anillos', 'Anillo Destello', 'Banda delgada con el destello en el centro. Para usar solo o junto a otros.', 'Talla', ['5', '6', '7', '8', '9', '10', 'No sé mi talla'], ['Plata 925' => 165000, 'Oro 18k' => 1290000]],
        ['Colgantes', 'Colgante Yod', 'La yod, la letra más pequeña del hebreo y el origen de nuestro nombre.', 'Largo de cadena', ['40 cm', '45 cm', '50 cm'], ['Oro 18k' => 1240000, 'Plata 925' => 175000]],
        ['Aretes', 'Argollas Alba', 'Argollas ovaladas de línea limpia, para todos los días. Se venden en par.', null, [''], ['Oro 18k' => 1520000, 'Plata 925' => 185000]],
        ['Anillos', 'Argolla Raíz', 'Argolla ancha con el destello grabado. Pensada para matrimonio o aniversario.', 'Talla', ['5', '6', '7', '8', '9', '10', 'No sé mi talla'], ['Oro 18k' => null, 'Plata 925' => 280000]],
        ['Colgantes', 'Medalla Inicial', 'Medalla con una inicial grabada. Escribe la letra que quieres en la nota del pedido.', 'Largo de cadena', ['40 cm', '45 cm', '50 cm'], ['Plata 925' => 230000, 'Oro 18k' => 1780000]],
        ['Aretes', 'Aretes Destello', 'Dos destellos con una piedra mínima al centro. Se venden en par.', null, [''], ['Oro 18k' => 1190000, 'Plata 925' => 155000]],
    ];

    public function run(): void
    {
        if (Producto::withTrashed()->exists()) {
            return;
        }
        foreach (self::PIEZAS as $n => [$categoria, $nombre, $descripcion, $opcion, $valores, $materiales]) {
            $slug = Str::slug($nombre);
            $producto = Producto::create([
                'categoria_id' => Categoria::firstOrCreate(['slug' => Str::slug($categoria)], ['nombre' => $categoria, 'orden' => $n])->id,
                'nombre' => $nombre, 'slug' => $slug, 'descripcion' => $descripcion, 'nombre_opcion' => $opcion, 'orden' => $n + 1,
            ]);
            $orden = 0;
            foreach ($materiales as $material => $precio) {
                $archivo = $slug.($material === 'Oro 18k' ? '-oro' : '-plata').'.svg';
                Storage::disk('public')->put("ejemplo/{$archivo}", file_get_contents(__DIR__."/ejemplo/{$archivo}"));
                $producto->fotos()->create(['ruta' => "ejemplo/{$archivo}", 'material' => $material, 'orden' => $orden]);
                foreach ($valores as $valor) {
                    $producto->variantes()->create(['material' => $material, 'opcion' => $valor, 'precio' => $precio, 'orden' => ++$orden]);
                }
            }
        }
    }
}
