<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cuota extends Model
{
    protected $table = 'cuotas';

    protected $guarded = [];

    protected $casts = ['numero' => 'integer', 'valor' => 'integer', 'vence_en' => 'date', 'recordada_en' => 'date'];

    protected static function booted(): void
    {
        // Con una fecha nueva, el recordatorio vuelve a empezar.
        static::updating(function (Cuota $c) {
            if ($c->isDirty('vence_en')) {
                $c->recordada_en = null;
            }
        });
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    /** Se recuerda al acercarse la fecha, el mismo día y luego cada semana mientras siga sin pagarse. */
    public function tocaRecordar(): bool
    {
        $hoy = today();

        return match (true) {
            $this->vence_en->gt($hoy->copy()->addDays((int) ajuste('recordatorio_dias'))) => false,
            $this->recordada_en === null => true,
            $this->vence_en->gte($hoy) => $this->vence_en->equalTo($hoy) && $this->recordada_en->lt($hoy),
            default => $this->recordada_en->lte($hoy->copy()->subWeek()),
        };
    }
}
