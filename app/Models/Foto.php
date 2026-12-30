<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Foto extends Model
{
    protected $table = 'fotos';

    protected $guarded = [];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function url(): string
    {
        // La marca de tiempo evita que el navegador siga mostrando una foto que ya se reemplazó.
        return Storage::disk(config('filesystems.medios'))->url($this->ruta).'?v='.$this->updated_at?->timestamp;
    }
}
