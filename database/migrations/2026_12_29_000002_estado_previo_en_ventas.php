<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $t) {
            $t->string('estado_cita_previo', 20)->nullable();
            $t->unsignedBigInteger('profesional_cita_previo')->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('ventas', fn (Blueprint $t) => $t->dropColumn(['estado_cita_previo', 'profesional_cita_previo']));
    }
};
