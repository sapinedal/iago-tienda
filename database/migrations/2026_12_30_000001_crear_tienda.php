<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('rol', 20)->default('vendedor');
            $t->boolean('activo')->default(true);
        });

        Schema::create('ajustes', function (Blueprint $t) {
            $t->string('clave')->primary();
            $t->jsonb('valor')->nullable();
        });

        foreach (['categorias', 'colecciones'] as $tabla) {
            Schema::create($tabla, function (Blueprint $t) {
                $t->id();
                $t->string('nombre', 80);
                $t->string('slug', 100)->unique();
                $t->unsignedInteger('orden')->default(0);
                $t->boolean('visible')->default(true);
                $t->timestamps();
            });
        }

        Schema::create('productos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('categoria_id')->constrained('categorias')->restrictOnDelete();
            $t->foreignId('coleccion_id')->nullable()->constrained('colecciones')->nullOnDelete();
            $t->string('nombre', 120);
            $t->string('slug', 140)->unique();
            $t->text('descripcion')->nullable();
            $t->string('nombre_opcion', 40)->nullable()->comment('Talla, Largo de cadena...');
            $t->boolean('visible')->default(true);
            $t->boolean('destacado')->default(false);
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('fotos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $t->string('ruta');
            $t->string('material', 60)->nullable()->comment('Vacío: sirve para todos los materiales');
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();
        });

        Schema::create('variantes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $t->string('material', 60);
            $t->string('opcion', 60)->default('');
            $t->unsignedBigInteger('precio')->nullable()->comment('Vacío: a consultar');
            $t->unsignedBigInteger('precio_anterior')->nullable();
            $t->unsignedInteger('existencias')->nullable()->comment('Vacío: sin control');
            $t->boolean('activa')->default(true);
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();
            $t->unique(['producto_id', 'material', 'opcion']);
        });

        Schema::create('cupones', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 40)->unique();
            $t->string('descripcion', 160)->nullable();
            $t->string('tipo', 20);
            $t->unsignedBigInteger('valor')->default(0);
            $t->unsignedBigInteger('descuento_maximo')->nullable();
            $t->unsignedBigInteger('compra_minima')->nullable();
            $t->timestamp('inicia_en')->nullable();
            $t->timestamp('vence_en')->nullable();
            $t->unsignedInteger('limite_usos')->nullable();
            $t->unsignedInteger('limite_por_cliente')->nullable();
            $t->boolean('activo')->default(true);
            $t->timestamps();
        });
        Schema::create('cupon_producto', function (Blueprint $t) {
            $t->foreignId('cupon_id')->constrained('cupones')->cascadeOnDelete();
            $t->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $t->primary(['cupon_id', 'producto_id']);
        });
        Schema::create('categoria_cupon', function (Blueprint $t) {
            $t->foreignId('cupon_id')->constrained('cupones')->cascadeOnDelete();
            $t->foreignId('categoria_id')->constrained('categorias')->cascadeOnDelete();
            $t->primary(['cupon_id', 'categoria_id']);
        });

        Schema::create('pedidos', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 30)->nullable()->unique();
            $t->uuid('clave')->unique()->comment('Evita duplicar el pedido si se pulsa dos veces');
            $t->string('estado', 20)->default('iniciado')->index();
            $t->string('nombre', 80);
            $t->string('telefono', 20)->index();
            $t->string('ciudad', 80);
            $t->string('nota', 400)->nullable();
            $t->unsignedBigInteger('subtotal');
            $t->unsignedBigInteger('descuento')->default(0);
            $t->unsignedBigInteger('envio')->nullable()->comment('Vacío: se acuerda');
            $t->boolean('envio_gratis')->default(false);
            $t->unsignedBigInteger('total');
            $t->foreignId('cupon_id')->nullable()->constrained('cupones')->nullOnDelete();
            $t->string('cupon_codigo', 40)->nullable();
            $t->string('origen', 40)->default('directo');
            $t->text('nota_interna')->nullable();
            $t->timestamp('acepto_datos_en');
            $t->timestamps();
            $t->index('created_at');
        });
        Schema::create('pedido_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $t->foreignId('producto_id')->nullable()->constrained('productos')->nullOnDelete();
            $t->foreignId('variante_id')->nullable()->constrained('variantes')->nullOnDelete();
            $t->string('nombre', 120);
            $t->string('material', 60);
            $t->string('opcion', 110)->default('');
            $t->unsignedBigInteger('precio')->nullable();
            $t->unsignedInteger('cantidad');
            $t->unsignedInteger('descontado')->default(0)->comment('Unidades restadas de existencias');
        });

        Schema::create('eventos', function (Blueprint $t) {
            $t->id();
            $t->string('tipo', 12);
            $t->foreignId('producto_id')->nullable()->constrained('productos')->cascadeOnDelete();
            $t->char('visitante', 40);
            $t->string('origen', 40);
            $t->timestamp('created_at')->useCurrent();
            $t->index(['tipo', 'created_at']);
            $t->index(['producto_id', 'tipo', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['eventos', 'pedido_items', 'pedidos', 'categoria_cupon', 'cupon_producto', 'cupones', 'variantes', 'fotos', 'productos', 'colecciones', 'categorias', 'ajustes'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['rol', 'activo']));
    }
};
