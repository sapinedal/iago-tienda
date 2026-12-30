<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $t->unsignedBigInteger('valor');
            $t->date('pagado_en');
            $t->string('medio', 40)->nullable();
            $t->string('nota', 200)->nullable();
            $t->timestamps();
        });

        Schema::create('cuotas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $t->unsignedSmallInteger('numero');
            $t->unsignedBigInteger('valor');
            $t->date('vence_en')->index();
            $t->date('recordada_en')->nullable()->comment('Último correo de recordatorio');
            $t->timestamps();
        });

        // Los pedidos que ya estaban pagados o enviados no deben aparecer con saldo.
        DB::statement("insert into pagos (pedido_id, valor, pagado_en, nota, created_at, updated_at)
            select id, total, updated_at::date, 'Registrado al activar los pagos', now(), now()
            from pedidos where estado in ('pagado', 'enviado') and total > 0");
    }

    public function down(): void
    {
        Schema::dropIfExists('cuotas');
        Schema::dropIfExists('pagos');
    }
};
