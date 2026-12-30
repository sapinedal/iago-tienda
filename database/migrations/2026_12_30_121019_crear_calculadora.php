<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('componentes', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 80)->unique();
            $t->unsignedBigInteger('precio_paquete');
            $t->unsignedInteger('unidades')->default(1);
            $t->boolean('activo')->default(true);
            $t->unsignedInteger('orden')->default(0);
            $t->timestamps();
        });

        Schema::table('variantes', function (Blueprint $t) {
            $t->unsignedBigInteger('costo')->nullable()->comment('Lo que le cuesta a la tienda; no se publica');
        });
    }

    public function down(): void
    {
        Schema::table('variantes', fn (Blueprint $t) => $t->dropColumn('costo'));
        Schema::dropIfExists('componentes');
    }
};
