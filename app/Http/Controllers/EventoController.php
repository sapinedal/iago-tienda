<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class EventoController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $datos = $request->validate([
            'tipo' => ['required', 'in:visita,clic,agregado'],
            'producto_id' => ['nullable', 'required_unless:tipo,visita', 'integer'],
            'origen' => ['nullable', 'string', 'max:200'],
        ]);
        $agente = (string) $request->userAgent();

        // No se cuentan robots ni el propio equipo de la tienda.
        if ($agente === '' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|headless/i', $agente) || $request->user()) {
            return response()->noContent();
        }
        $producto = $datos['tipo'] === 'visita' ? null : Producto::publicado()->find($datos['producto_id']);
        if ($datos['tipo'] === 'visita' || $producto) {
            Evento::create([
                'tipo' => $datos['tipo'],
                'producto_id' => $producto?->id,
                // Huella anónima que cambia cada día: cuenta personas sin guardar la IP ni seguirlas.
                'visitante' => hash_hmac('sha1', $request->ip().'|'.$agente.'|'.today()->toDateString(), config('app.key')),
                'origen' => self::origen($datos['origen'] ?? null),
            ]);
        }

        return response()->noContent();
    }

    public static function origen(?string $valor): string
    {
        return Str::limit(Str::slug((string) $valor), 40, '') ?: 'directo';
    }
}
