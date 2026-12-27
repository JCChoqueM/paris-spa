<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cita_reprogramaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cita_id')->constrained('citas')->cascadeOnDelete();

            $table->date('fecha_anterior');
            $table->time('hora_inicio_anterior');
            $table->time('hora_fin_anterior');

            $table->date('fecha_nueva');
            $table->time('hora_inicio_nueva');
            $table->time('hora_fin_nueva');

            $table->foreignId('profesional_anterior_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('profesional_nuevo_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cabina_anterior_id')->nullable()->constrained('cabinas')->nullOnDelete();
            $table->foreignId('cabina_nueva_id')->nullable()->constrained('cabinas')->nullOnDelete();

            $table->string('motivo', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['cita_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cita_reprogramaciones');
    }
};
