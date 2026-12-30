<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_sesiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('tratamiento_id')->nullable()->constrained('tratamientos')->nullOnDelete();
            $table->foreignId('cabina_id')->nullable()->constrained('cabinas')->nullOnDelete();
            $table->string('titulo', 150);
            $table->unsignedSmallInteger('sesiones_total');
            $table->unsignedSmallInteger('sesiones_previas')->default(0);
            $table->decimal('precio_unitario_ref', 10, 2)->default(0);
            $table->decimal('subtotal_ref', 10, 2)->default(0);
            $table->enum('descuento_tipo', ['monto', 'porcentaje'])->default('monto');
            $table->decimal('descuento_valor', 10, 2)->default(0);
            $table->decimal('descuento_monto', 10, 2)->default(0);
            $table->decimal('credito_previo', 10, 2)->default(0);
            $table->decimal('total_acordado', 10, 2)->default(0);
            $table->enum('estado', ['activo', 'completado', 'cancelado'])->default('activo');
            $table->text('notas')->nullable();
            $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['cliente_id', 'estado']);
        });

        Schema::create('plan_sesion_registros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_sesion_id')->constrained('plan_sesiones')->cascadeOnDelete();
            $table->foreignId('cita_id')->nullable()->constrained('citas')->nullOnDelete();
            $table->foreignId('profesional_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cabina_id')->nullable()->constrained('cabinas')->nullOnDelete();
            $table->date('fecha');
            $table->string('nota', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['plan_sesion_id', 'fecha']);
            $table->index('cita_id');
        });

        Schema::create('plan_sesion_pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_sesion_id')->constrained('plan_sesiones')->cascadeOnDelete();
            $table->foreignId('venta_id')->nullable()->constrained('ventas')->nullOnDelete();
            $table->decimal('monto', 10, 2);
            $table->string('metodo_pago', 30);
            $table->dateTime('fecha');
            $table->string('nota', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['plan_sesion_id', 'fecha']);
            $table->index('venta_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_sesion_pagos');
        Schema::dropIfExists('plan_sesion_registros');
        Schema::dropIfExists('plan_sesiones');
    }
};
