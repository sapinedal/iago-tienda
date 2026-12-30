<?php

namespace App\Mail;

use App\Models\Cuota;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class PagosProximos extends Mailable
{
    use Queueable, SerializesModels;

    /** @param  Collection<int, array{cuota: Cuota, falta: int}>  $pagos  Vacía: correo de prueba. */
    public function __construct(public Collection $pagos) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: match (true) {
            $this->pagos->isEmpty() => 'Prueba de los recordatorios de iago',
            $this->pagos->count() === 1 => 'Pago próximo: '.$this->pagos->first()['cuota']->pedido->nombre.', '.pesos($this->pagos->first()['falta']),
            default => "Tienes {$this->pagos->count()} pagos próximos o vencidos",
        });
    }

    public function content(): Content
    {
        return new Content(markdown: 'correos.pagos-proximos');
    }
}
