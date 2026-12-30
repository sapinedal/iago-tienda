<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** En una venta registrada a mano puede no saberse el teléfono ni la ciudad, y el cliente no aceptó nada en la web. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $t) {
            $t->string('telefono', 20)->nullable()->change();
            $t->string('ciudad', 80)->nullable()->change();
            $t->timestamp('acepto_datos_en')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Los pedidos manuales sin esos datos impedirían volver atrás; las columnas se quedan opcionales.
    }
};
