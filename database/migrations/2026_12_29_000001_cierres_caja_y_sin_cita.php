<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
return new class extends Migration {
    public function up(): void
    {
        Schema::create('cierres_caja', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('cabina_id')->nullable();
            $t->unsignedBigInteger('user_id');
            $t->decimal('esperado', 10, 2);
            $t->decimal('contado', 10, 2);
            $t->decimal('recibido', 10, 2)->nullable();
            $t->unsignedBigInteger('confirmado_por')->nullable();
            $t->string('nota')->nullable();
            $t->timestamps();
        });
        Schema::table('ventas', fn (Blueprint $t) => $t->unsignedBigInteger('cierre_caja_id')->nullable()->index());
        Schema::table('citas', fn (Blueprint $t) => $t->boolean('sin_cita')->default(false));
        // Las ventas de días anteriores no entran en el primer cierre
        DB::table('ventas')->whereDate('fecha', '<', now()->toDateString())->update(['cierre_caja_id' => 0]);
    }
    public function down(): void
    {
        Schema::table('ventas', fn (Blueprint $t) => $t->dropColumn('cierre_caja_id'));
        Schema::table('citas', fn (Blueprint $t) => $t->dropColumn('sin_cita'));
        Schema::dropIfExists('cierres_caja');
    }
};
