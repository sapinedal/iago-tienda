<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoItem extends Model
{
    public $timestamps = false;

    protected $table = 'pedido_items';

    protected $guarded = [];

    protected $casts = ['precio' => 'integer', 'cantidad' => 'integer', 'descontado' => 'integer'];

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class)->withTrashed();
    }

    public function detalle(): string
    {
        return collect([$this->material, $this->opcion])->filter()->implode(' · ');
    }
}
