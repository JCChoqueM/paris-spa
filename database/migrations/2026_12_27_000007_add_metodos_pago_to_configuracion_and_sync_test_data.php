<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('configuracion_empresa') && ! Schema::hasColumn('configuracion_empresa', 'metodos_pago')) {
            Schema::table('configuracion_empresa', function (Blueprint $table) {
                $table->json('metodos_pago')->nullable()->after('dias_laborales');
            });

            DB::table('configuracion_empresa')
                ->whereNull('metodos_pago')
                ->update(['metodos_pago' => json_encode(['efectivo', 'qr'])]);
        }

        // Sincronizar ventas/pagos de prueba con los métodos activos configurados por defecto (efectivo y qr)
        if (Schema::hasTable('venta_pagos')) {
            DB::table('venta_pagos')
                ->whereIn('metodo', ['tarjeta', 'transferencia'])
                ->update(['metodo' => 'qr']);

            DB::table('venta_pagos')
                ->where('metodo', 'otro')
                ->update(['metodo' => 'efectivo']);
        }

        if (Schema::hasTable('ventas')) {
            DB::table('ventas')
                ->whereIn('metodo_pago', ['tarjeta', 'transferencia'])
                ->update(['metodo_pago' => 'qr']);

            DB::table('ventas')
                ->where('metodo_pago', 'otro')
                ->update(['metodo_pago' => 'efectivo']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('configuracion_empresa') && Schema::hasColumn('configuracion_empresa', 'metodos_pago')) {
            Schema::table('configuracion_empresa', function (Blueprint $table) {
                $table->dropColumn('metodos_pago');
            });
        }
    }
};
