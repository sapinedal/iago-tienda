<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Variante extends Model
{
    protected $table = 'variantes';

    protected $guarded = [];

    protected $casts = ['activa' => 'boolean', 'costo' => 'integer', 'precio' => 'integer', 'precio_anterior' => 'integer', 'existencias' => 'integer'];

    protected static function booted(): void
    {
        static::saving(fn (Variante $v) => $v->opcion = trim((string) $v->opcion));
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /** "Talla: 7", como se guarda en el pedido. */
    public function opcionConNombre(): string
    {
        return $this->opcion === '' ? '' : ($this->producto->nombre_opcion ?: 'Opción').': '.$this->opcion;
    }

    public function disponible(): bool
    {
        return $this->activa && ($this->existencias === null || $this->existencias > 0);
    }
}
