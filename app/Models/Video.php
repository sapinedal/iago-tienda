<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Video extends Model
{
    protected $table = 'videos';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::deleted(fn (Video $v) => Storage::disk(config('filesystems.medios'))->delete($v->ruta));
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function url(): string
    {
        return Storage::disk(config('filesystems.medios'))->url($this->ruta);
    }
}
