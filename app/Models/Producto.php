<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Producto extends Model
{
    use SoftDeletes;

    protected $table = 'productos';

    protected $guarded = [];

    protected $casts = ['visible' => 'boolean', 'destacado' => 'boolean'];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function coleccion(): BelongsTo
    {
        return $this->belongsTo(Coleccion::class);
    }

    public function fotos(): HasMany
    {
        return $this->hasMany(Foto::class)->orderBy('orden')->orderBy('id');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class)->orderBy('orden')->orderBy('id');
    }

    public function variantes(): HasMany
    {
        return $this->hasMany(Variante::class)->orderBy('orden')->orderBy('id');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }

    public function scopePublicado(Builder $q): void
    {
        $q->where('visible', true)
            ->whereHas('categoria', fn ($c) => $c->where('visible', true))
            ->whereHas('variantes', fn ($v) => $v->where('activa', true));
    }

    /** Porcentaje sobre el costo: el de su categoría o, si no tiene, el de los ajustes. */
    public function ganancia(): int
    {
        return $this->categoria?->ganancia ?? (int) ajuste('ganancia_porcentaje');
    }

    public function agotado(): bool
    {
        return ! $this->variantes->contains(fn (Variante $v) => $v->disponible());
    }

    public function fotoPara(?string $material = null): ?Foto
    {
        return $this->fotos->firstWhere('material', $material)
            ?? $this->fotos->first(fn (Foto $f) => blank($f->material))
            ?? $this->fotos->first();
    }

    /** Texto de precio para el catálogo: "Desde $165.000". */
    public function precioDesde(): string
    {
        if ($this->agotado()) {
            return 'Agotada';
        }
        $precios = $this->variantes->filter(fn (Variante $v) => $v->disponible())->pluck('precio');
        $conocidos = $precios->whereNotNull()->unique();
        if ($conocidos->isEmpty()) {
            return 'Precio a consultar';
        }

        return ($precios->unique()->count() > 1 ? 'Desde ' : '').pesos($conocidos->min());
    }
}
