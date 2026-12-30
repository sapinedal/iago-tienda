<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias', fn (Blueprint $t) => $t->unsignedSmallInteger('ganancia')->nullable()->comment('Porcentaje sobre el costo; vacío usa el de los ajustes'));
        Schema::table('pedidos', fn (Blueprint $t) => $t->string('medio_pago', 60)->nullable()->comment('El que eligió el cliente en la tienda'));

        DB::table('categorias')->whereIn('slug', ['manillas', 'anillos'])->update(['ganancia' => 35]);
        DB::table('categorias')->where('slug', 'cadenas')->update(['ganancia' => 25]);

        // Guardar los ajustes copia también los textos iniciales. Los que nadie cambió se quitan para que rijan los nuevos.
        $viejos = [
            'privacidad' => fn (string $v) => str_starts_with($v, 'BORRADOR'),
            'aviso' => fn (string $v) => $v === 'Piezas, imágenes y precios de ejemplo.',
            'mensaje_pedido' => fn (string $v) => preg_replace('/\s+/', ' ', trim($v)) === 'Hola, iago. Quiero hacer el pedido {numero}: {productos} Subtotal: {subtotal} Descuento: {descuento} Envío: {envio} Total: {total} Nombre: {nombre} Ciudad: {ciudad} Nota: {nota}',
        ];
        foreach ($viejos as $clave => $sinCambios) {
            $valor = json_decode((string) DB::table('ajustes')->where('clave', $clave)->value('valor'), true);
            if (is_string($valor) && $sinCambios($valor)) {
                DB::table('ajustes')->where('clave', $clave)->delete();
            }
        }
        Cache::forget('ajustes');
    }

    public function down(): void
    {
        Schema::table('pedidos', fn (Blueprint $t) => $t->dropColumn('medio_pago'));
        Schema::table('categorias', fn (Blueprint $t) => $t->dropColumn('ganancia'));
    }
};
