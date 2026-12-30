<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Coleccion;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TiendaController extends Controller
{
    public function inicio(Request $request): View
    {
        $con = fn ($q) => $q->publicado();
        $categorias = Categoria::where('visible', true)->whereHas('productos', $con)->orderBy('orden')->orderBy('id')->get();
        $colecciones = Coleccion::where('visible', true)->whereHas('productos', $con)->orderBy('orden')->orderBy('id')->get();
        $categoria = $categorias->firstWhere('slug', $request->query('categoria'));
        $coleccion = $colecciones->firstWhere('slug', $request->query('coleccion'));

        $productos = Producto::publicado()->with(['fotos', 'variantes' => fn ($q) => $q->where('activa', true)])
            ->when($categoria, fn ($q) => $q->where('categoria_id', $categoria->id))
            ->when($coleccion, fn ($q) => $q->where('coleccion_id', $coleccion->id))
            ->orderByDesc('destacado')->orderBy('orden')->orderBy('id')
            ->paginate(24)->withQueryString()->fragment('piezas');

        return view('tienda.inicio', compact('categorias', 'colecciones', 'categoria', 'coleccion', 'productos'));
    }

    public function joya(string $slug): View
    {
        $producto = Producto::publicado()->with(['fotos', 'videos', 'categoria', 'variantes' => fn ($q) => $q->where('activa', true)])
            ->where('slug', $slug)->firstOrFail();

        return view('tienda.joya', ['producto' => $producto]);
    }

    public function privacidad(): View
    {
        return view('tienda.privacidad');
    }

    public function sitemap(): Response
    {
        return response()->view('tienda.sitemap', ['productos' => Producto::publicado()->get(['slug', 'updated_at'])])
            ->header('Content-Type', 'application/xml');
    }
}
