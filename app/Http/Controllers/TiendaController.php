<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Coleccion;
use App\Models\Producto;
use App\Services\MensajeWhatsApp;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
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

        // Primero las de la misma categoría.
        $relacionadas = Producto::publicado()->with(['fotos', 'variantes' => fn ($q) => $q->where('activa', true)])->whereKeyNot($producto->id)
            ->orderByRaw('(categoria_id = ?) desc', [$producto->categoria_id])->orderByDesc('destacado')->orderBy('orden')->orderBy('id')->limit(4)->get();

        return view('tienda.joya', compact('producto', 'relacionadas'));
    }

    public function privacidad(): View
    {
        $politica = MensajeWhatsApp::rellenar((string) ajuste('privacidad'), [
            'responsable' => ajuste('responsable_nombre'), 'documento' => ajuste('responsable_documento'), 'direccion' => ajuste('responsable_direccion'),
            'correo' => ajuste('correo'), 'whatsapp' => ajuste('whatsapp') ? '+'.ajuste('whatsapp') : '',
            'responsable_o_iago' => ajuste('responsable_nombre') ?: 'El equipo de iago',
        ]);

        return view('tienda.privacidad', ['politica' => Str::markdown($politica, ['html_input' => 'escape', 'allow_unsafe_links' => false])]);
    }

    public function sitemap(): Response
    {
        return response()->view('tienda.sitemap', ['productos' => Producto::publicado()->get(['slug', 'updated_at'])])
            ->header('Content-Type', 'application/xml');
    }
}
