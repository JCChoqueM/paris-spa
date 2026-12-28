<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cliente_historiales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('cita_id')->nullable()->constrained('citas')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha');
            $table->string('motivo_consulta', 255)->nullable();
            $table->text('diagnostico_observaciones')->nullable();
            $table->text('tratamiento_realizado')->nullable();
            $table->text('productos_recomendados')->nullable();
            $table->date('proximo_encuentro_fecha')->nullable();
            $table->text('proximo_encuentro_plan')->nullable();
            $table->foreignId('cita_proxima_id')->nullable()->constrained('citas')->nullOnDelete();
            $table->timestamps();

            $table->index(['cliente_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cliente_historiales');
    }
};
