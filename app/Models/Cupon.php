<?php

namespace App\Models;

use App\Enums\EstadoPedido;
use App\Enums\TipoCupon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cupon extends Model
{
    protected $table = 'cupones';

    protected $guarded = [];

    protected $casts = [
        'tipo' => TipoCupon::class, 'activo' => 'boolean', 'inicia_en' => 'datetime', 'vence_en' => 'datetime',
        'valor' => 'integer', 'descuento_maximo' => 'integer', 'compra_minima' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(fn (Cupon $c) => $c->codigo = self::normalizar($c->codigo));
    }

    public static function normalizar(?string $codigo): string
    {
        return mb_strtoupper(preg_replace('/\s+/', '', (string) $codigo));
    }

    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'cupon_producto');
    }

    public function categorias(): BelongsToMany
    {
        return $this->belongsToMany(Categoria::class, 'categoria_cupon');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    /** Solo cuentan los pedidos que la tienda confirmó. */
    public function usos(): HasMany
    {
        return $this->pedidos()->whereIn('estado', EstadoPedido::efectivos());
    }

    public function resumen(): string
    {
        return match ($this->tipo) {
            TipoCupon::Porcentaje => $this->valor.' % de descuento',
            TipoCupon::Valor => pesos($this->valor).' de descuento',
            TipoCupon::Envio => 'Envío gratis',
        };
    }

    /** ¿El descuento aplica a esta pieza? Sin restricciones, aplica a todas. */
    public function cubre(Producto $p): bool
    {
        if ($this->productos->isEmpty() && $this->categorias->isEmpty()) {
            return true;
        }

        return $this->productos->contains($p->id) || $this->categorias->contains($p->categoria_id);
    }
}
