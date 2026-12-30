<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Services\Cotizador;
use App\Services\MensajeWhatsApp;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PedidoController extends Controller
{
    private const ITEMS = [
        'items' => ['present', 'array', 'max:50'],
        'items.*.variante_id' => ['required', 'integer', 'min:1'],
        'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:999'],
        'cupon' => ['nullable', 'string', 'max:40'],
    ];

    public function __construct(private Cotizador $cotizador) {}

    public function cotizar(Request $request): JsonResponse
    {
        $d = $request->validate(self::ITEMS);

        return response()->json($this->presentar($this->cotizador->cotizar($d['items'], $d['cupon'] ?? null)));
    }

    public function guardar(Request $request): JsonResponse
    {
        $d = $request->validate(self::ITEMS + [
            'clave' => ['required', 'uuid'],
            'total_visto' => ['required', 'integer'],
            'nombre' => ['required', 'string', 'max:80'],
            'telefono' => ['required', 'string', 'max:25', 'regex:/^[\d\s()+\-.]+$/', function ($a, $v, $falla) {
                if (! preg_match('/^\d{8,15}$/', MensajeWhatsApp::telefono($v))) {
                    $falla('Escribe un número de WhatsApp válido.');
                }
            }],
            'ciudad' => ['nullable', 'string', 'max:80'],
            'nota' => ['nullable', 'string', 'max:400'],
            'medio_pago' => ['nullable', 'string', Rule::in(array_column(ajuste('medios_pago') ?? [], 'nombre'))],
            'acepta' => ['accepted'],
            'origen' => ['nullable', 'string', 'max:200'],
        ], ['acepta.accepted' => 'Acepta el tratamiento de tus datos para enviar el pedido.', 'medio_pago.in' => 'Esa forma de pago ya no está disponible. Actualiza la página y elige otra.', 'telefono.regex' => 'Escribe un número de WhatsApp válido.']);

        // Mismo intento repetido (doble clic, reintento de red): se devuelve el pedido ya creado.
        if ($ya = Pedido::with('items')->firstWhere('clave', $d['clave'])) {
            return $this->listo($ya);
        }

        $telefono = MensajeWhatsApp::telefono($d['telefono']);
        $c = $this->cotizador->cotizar($d['items'], $d['cupon'] ?? null, $telefono);

        $cambio = match (true) {
            $c['lineas']->isEmpty() => 'Tu pedido quedó sin piezas disponibles.',
            (bool) $c['avisos'] => implode(' ', $c['avisos']).' Revisa tu pedido y vuelve a enviarlo.',
            $c['cupon_error'] !== null => $c['cupon_error'].' Revisa el total y vuelve a enviar.',
            $c['total'] !== $d['total_visto'] => 'Los precios cambiaron mientras comprabas. Revisa el total y vuelve a enviar.',
            default => null,
        };
        if ($cambio) {
            return response()->json(['mensaje' => $cambio, 'carrito' => $this->presentar($c)], 409);
        }

        try {
            $pedido = DB::transaction(function () use ($d, $c, $telefono) {
                $p = Pedido::create([
                    'clave' => $d['clave'], 'nombre' => trim($d['nombre']), 'telefono' => $telefono, 'ciudad' => filled($d['ciudad'] ?? null) ? trim($d['ciudad']) : null,
                    'nota' => $d['nota'] ?? null, 'medio_pago' => $d['medio_pago'] ?? null, 'subtotal' => $c['subtotal'], 'descuento' => $c['descuento'],
                    'envio' => $c['envio'], 'envio_gratis' => $c['envio_gratis'], 'total' => $c['total'],
                    'cupon_id' => $c['cupon']?->id, 'cupon_codigo' => $c['cupon']?->codigo,
                    'origen' => EventoController::origen($d['origen'] ?? null), 'acepto_datos_en' => now(),
                ]);
                $p->numerar();
                $p->items()->createMany($c['lineas']->map(fn ($l) => [
                    'producto_id' => $l['producto']->id, 'variante_id' => $l['variante_id'], 'nombre' => $l['nombre'],
                    'material' => $l['material'], 'opcion' => $l['opcion'], 'precio' => $l['precio'], 'cantidad' => $l['cantidad'],
                ])->all());

                return $p;
            });
        } catch (UniqueConstraintViolationException) {
            $pedido = Pedido::where('clave', $d['clave'])->firstOrFail();
        }

        return $this->listo($pedido->load('items'));
    }

    private function listo(Pedido $p): JsonResponse
    {
        return response()->json(['numero' => $p->numero, 'whatsapp' => $p->urlWhatsApp()]);
    }

    /** Lo que ve el navegador: textos listos, sin datos internos. */
    private function presentar(array $c): array
    {
        return [
            'lineas' => $c['lineas']->map(fn ($l) => [
                'variante_id' => $l['variante_id'], 'cantidad' => $l['cantidad'], 'maximo' => $l['maximo'],
                'nombre' => $l['nombre'], 'detalle' => collect([$l['material'], $l['opcion']])->filter()->implode(' · '),
                'foto' => $l['producto']->fotoPara($l['material'])?->url(), 'url' => route('joya', $l['producto']->slug, false),
                'valor' => pesos($l['subtotal']),
            ])->values(),
            'subtotal' => pesos($c['subtotal']),
            'cupon' => $c['cupon'] ? ['codigo' => $c['cupon']->codigo, 'resumen' => $c['cupon']->resumen()] : null,
            'cupon_error' => $c['cupon_error'],
            'descuento' => $c['descuento'] ? '-'.pesos($c['descuento']) : null,
            'envio' => $c['envio_gratis'] ? 'Gratis' : ($c['envio'] === null ? 'Se acuerda por WhatsApp' : pesos($c['envio'])),
            'total' => $c['por_consultar'] ? ($c['subtotal'] ? pesos($c['total']).' + piezas a consultar' : 'A consultar') : pesos($c['total']),
            'total_numero' => $c['total'],
            'avisos' => $c['avisos'],
        ];
    }
}
