<?php

namespace App\Console\Commands;

use App\Enums\EstadoPedido;
use App\Mail\PagosProximos;
use App\Models\Cuota;
use App\Models\Pedido;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/** Puede correr varias veces al día: cada cuota se marca solo cuando su correo salió. */
#[Signature('pagos:recordar')]
#[Description('Avisa por correo de las cuotas próximas o vencidas')]
class RecordarPagos extends Command
{
    public function handle(): int
    {
        $correo = ajuste('recordatorio_correo');
        if (blank($correo)) {
            $this->warn('Falta el correo de los recordatorios en Ajustes.');

            return self::SUCCESS;
        }

        $pagos = Pedido::with(['pagos', 'cuotas.pedido.pagos', 'cuotas.pedido.cuotas'])->whereIn('estado', EstadoPedido::efectivos())
            ->whereHas('cuotas', fn ($q) => $q->where('vence_en', '<=', today()->addDays((int) ajuste('recordatorio_dias'))))->get()
            ->flatMap(function (Pedido $p) {
                $falta = $p->faltaPorCuota();

                return $p->cuotas->filter(fn (Cuota $c) => $falta[$c->id] > 0 && $c->tocaRecordar())
                    ->map(fn (Cuota $c) => ['cuota' => $c, 'falta' => $falta[$c->id]]);
            })->sortBy(fn (array $p) => $p['cuota']->vence_en)->values();

        if ($pagos->isNotEmpty()) {
            Mail::to($correo)->send(new PagosProximos($pagos));
            Cuota::whereKey($pagos->map(fn (array $p) => $p['cuota']->id))->update(['recordada_en' => today()]);
        }
        $this->info("Pagos avisados: {$pagos->count()}");

        return self::SUCCESS;
    }
}
