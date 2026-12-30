<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Insumo con el que se arma una joya. Se compra por paquete y se cobra por unidad. */
class Componente extends Model
{
    protected $table = 'componentes';

    protected $guarded = [];

    protected $casts = ['precio_paquete' => 'integer', 'unidades' => 'integer', 'activo' => 'boolean'];

    /** Costo de varias unidades, redondeado hacia arriba al peso. */
    public function costo(int $cantidad = 1): int
    {
        return intdiv($this->precio_paquete * $cantidad + $this->unidades - 1, $this->unidades);
    }
}
