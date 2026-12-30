<?php

namespace App\Console\Commands;

use App\Models\Categoria;
use App\Models\Foto;
use App\Models\Producto;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Una fila por combinación de material y opción. Las celdas vacías no cambian lo que ya hay en la tienda
 * y nada se publica solo: los productos nuevos entran ocultos.
 */
#[Signature('tienda:importar {carpeta=database/catalogo : Carpeta con productos.csv y fotos/} {--solo-fotos : Reemplaza las fotos ya cargadas sin tocar textos, precios ni existencias}')]
#[Description('Crea o actualiza productos desde una hoja de cálculo')]
class ImportarCatalogo extends Command
{
    public const SIN_MATERIAL = 'Por confirmar';

    private const COLUMNAS = ['producto', 'categoria', 'descripcion', 'nombre_opcion', 'material', 'opcion', 'precio', 'existencias', 'fotos'];

    public function handle(): int
    {
        $carpeta = Str::startsWith($this->argument('carpeta'), '/') ? $this->argument('carpeta') : base_path($this->argument('carpeta'));
        if (! is_file("{$carpeta}/productos.csv")) {
            $this->error("No encuentro {$carpeta}/productos.csv");

            return self::FAILURE;
        }
        if ($this->option('solo-fotos')) {
            return $this->reemplazarFotos($carpeta);
        }
        $filas = $this->leer("{$carpeta}/productos.csv");
        $errores = $filas ? $this->errores($filas, $carpeta) : ['Las columnas deben ser: '.implode(', ', self::COLUMNAS)];
        if ($errores) {
            $this->error('No se importó nada:');
            $this->line($errores);

            return self::FAILURE;
        }

        DB::transaction(fn () => $filas->groupBy(fn (array $f) => Str::slug($f['producto']))
            ->each(fn (Collection $grupo, string $slug) => $this->guardar($slug, $grupo, $carpeta)));

        return self::SUCCESS;
    }

    private function reemplazarFotos(string $carpeta): int
    {
        $cambiadas = 0;
        foreach (Foto::where('ruta', 'like', 'productos/%')->get() as $foto) {
            $archivo = "{$carpeta}/fotos/".basename($foto->ruta);
            if (is_file($archivo)) {
                Storage::disk(config('filesystems.medios'))->put($foto->ruta, file_get_contents($archivo), 'public');
                $foto->touch();
                $cambiadas++;
            }
        }
        $this->info("Fotos reemplazadas: {$cambiadas}");

        return self::SUCCESS;
    }

    /** @return Collection<int, array<string, string>>|null Nulo si las columnas no son las esperadas. */
    private function leer(string $archivo): ?Collection
    {
        $lineas = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($archivo));
        $separador = str_contains(strtok($lineas, "\n"), ';') ? ';' : ',';
        $recurso = fopen('php://temp', 'r+');
        fwrite($recurso, $lineas);
        rewind($recurso);
        if (array_map('trim', fgetcsv($recurso, null, $separador, '"', '') ?: []) !== self::COLUMNAS) {
            return null;
        }
        $filas = collect();
        for ($n = 2; ($celdas = fgetcsv($recurso, null, $separador, '"', '')) !== false; $n++) {
            if (trim(implode('', $celdas)) !== '') {
                $celdas = array_slice(array_pad($celdas, count(self::COLUMNAS), ''), 0, count(self::COLUMNAS));
                $filas->push(array_combine(self::COLUMNAS, array_map('trim', $celdas)) + ['fila' => (string) $n]);
            }
        }

        return $filas;
    }

    /** @return list<string> */
    private function errores(Collection $filas, string $carpeta): array
    {
        $errores = [];
        $vistas = [];
        foreach ($filas as $f) {
            $mal = function (string $texto) use (&$errores, $f) {
                $errores[] = "Fila {$f['fila']}: {$texto}";
            };
            $slug = Str::slug($f['producto']);
            if ($slug === '' || mb_strlen($f['producto']) > 120) {
                $mal('falta el nombre del producto o es muy largo');
            }
            if ($f['categoria'] === '' || mb_strlen($f['categoria']) > 80) {
                $mal('falta la categoría o es muy larga');
            }
            if (max(mb_strlen($f['material']), mb_strlen($f['opcion'])) > 60 || mb_strlen($f['nombre_opcion']) > 40) {
                $mal('material, opción o nombre de la opción muy largos');
            }
            if ($f['precio'] !== '' && leerPesos($f['precio']) === null) {
                $mal("precio no válido: {$f['precio']}");
            }
            if ($f['existencias'] !== '' && ! preg_match('/^\d{1,6}$/', $f['existencias'])) {
                $mal("existencias no válidas: {$f['existencias']}");
            }
            foreach ($this->fotos($f) as $foto) {
                if ($foto !== basename($foto) || ! in_array(@getimagesize("{$carpeta}/fotos/{$foto}")['mime'] ?? null, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    $mal("no encuentro la foto {$foto} o no es JPG, PNG o WebP");
                }
            }
            $clave = $slug.'|'.$f['material'].'|'.$f['opcion'];
            if (isset($vistas[$clave])) {
                $mal('repite el producto, material y opción de otra fila');
            }
            $vistas[$clave] = true;
        }

        return $errores;
    }

    private function guardar(string $slug, Collection $filas, string $carpeta): void
    {
        $producto = Producto::withTrashed()->firstWhere('slug', $slug);
        if ($producto?->trashed()) {
            $this->warn("Omitido (está borrado en el panel): {$producto->nombre}");

            return;
        }
        $primera = $filas->first();
        $categoria = Categoria::firstOrCreate(['slug' => Str::slug($primera['categoria'])],
            ['nombre' => $primera['categoria'], 'orden' => (int) Categoria::max('orden') + 1]);
        $producto ??= new Producto(['slug' => $slug, 'visible' => false, 'orden' => (int) Producto::max('orden') + 1]);
        $nuevo = ! $producto->exists;
        $producto->fill(['nombre' => $primera['producto'], 'categoria_id' => $categoria->id]
            + array_filter(['descripcion' => $primera['descripcion'], 'nombre_opcion' => $primera['nombre_opcion']], filled(...)))->save();

        foreach ($filas as $f) {
            $datos = array_filter(['precio' => leerPesos($f['precio']), 'existencias' => $f['existencias']], filled(...));
            $variante = $producto->variantes()->firstOrNew(['material' => $f['material'] ?: self::SIN_MATERIAL, 'opcion' => $f['opcion']]);
            if (! $variante->exists && $f['material'] !== '') {
                // Al confirmar el material se conservan el precio y las existencias puestos en el panel.
                $pendiente = $producto->variantes()->firstWhere(['material' => self::SIN_MATERIAL, 'opcion' => $f['opcion']]);
                $variante = $pendiente?->fill(['material' => $f['material']]) ?? $variante;
            }
            if (! $variante->exists) {
                $variante->orden = (int) $producto->variantes()->max('orden') + 1;
            }
            if ($variante->costo !== null) {
                unset($datos['precio']); // su precio ya se calcula con el costo y la ganancia
            }
            $variante->fill($datos)->save();
            foreach ($this->fotos($f) as $foto) {
                $ruta = "productos/{$slug}/{$foto}";
                Storage::disk(config('filesystems.medios'))->put($ruta, file_get_contents("{$carpeta}/fotos/{$foto}"), 'public');
                $producto->fotos()->firstOrCreate(['ruta' => $ruta], ['orden' => (int) $producto->fotos()->max('orden') + 1]);
            }
        }
        $this->line(($nuevo ? 'Creado (oculto): ' : 'Actualizado: ').$producto->nombre);
    }

    /** @param  array<string, string>  $fila
     * @return list<string> */
    private function fotos(array $fila): array
    {
        return array_values(array_filter(array_map('trim', explode('|', $fila['fotos']))));
    }
}
