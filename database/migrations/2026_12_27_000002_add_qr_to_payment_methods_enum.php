<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Agregar 'qr' manteniendo 'tarjeta' y 'transferencia' para conservar registros históricos
        DB::statement("ALTER TABLE ventas MODIFY COLUMN metodo_pago ENUM('efectivo','qr','mixto','otro','tarjeta','transferencia') NOT NULL DEFAULT 'efectivo'");
        DB::statement("ALTER TABLE venta_pagos MODIFY COLUMN metodo ENUM('efectivo','qr','otro','tarjeta','transferencia') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE ventas MODIFY COLUMN metodo_pago ENUM('efectivo','tarjeta','transferencia','mixto','otro') NOT NULL DEFAULT 'efectivo'");
        DB::statement("ALTER TABLE venta_pagos MODIFY COLUMN metodo ENUM('efectivo','tarjeta','transferencia','otro') NOT NULL");
    }
};
