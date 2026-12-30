<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    protected $table = 'categorias';

    protected $guarded = [];

    protected $casts = ['visible' => 'boolean', 'ganancia' => 'integer'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }
}
