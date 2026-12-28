<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('producto_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->foreignId('cabina_id')->constrained('cabinas')->cascadeOnDelete();
            $table->integer('stock_actual')->default(0);
            $table->integer('stock_minimo')->nullable();
            $table->timestamps();

            $table->unique(['producto_id', 'cabina_id']);
        });

        // Backfill: asignar el stock actual existente a la primera sucursal activa
        // y crear filas en 0 para las demás sucursales existentes.
        $cabinas = DB::table('cabinas')->orderByDesc('activo')->orderBy('nombre')->orderBy('id')->get(['id']);
        if ($cabinas->isNotEmpty()) {
            $primeraCabinaId = $cabinas->first()->id;
            $ahora = now();
            $productos = DB::table('productos')->get(['id', 'stock_actual']);
            $rows = [];
            foreach ($productos as $p) {
                foreach ($cabinas as $cabina) {
                    $rows[] = [
                        'producto_id'  => $p->id,
                        'cabina_id'    => $cabina->id,
                        'stock_actual' => ((int) $cabina->id === (int) $primeraCabinaId) ? (int) $p->stock_actual : 0,
                        'stock_minimo' => null,
                        'created_at'   => $ahora,
                        'updated_at'   => $ahora,
                    ];
                }
            }
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('producto_stocks')->insertOrIgnore($chunk);
            }
        }

        Schema::table('movimientos_stock', function (Blueprint $table) {
            $table->foreignId('cabina_id')->nullable()->after('producto_id')->constrained('cabinas')->nullOnDelete();
            $table->foreignId('cabina_destino_id')->nullable()->after('cabina_id')->constrained('cabinas')->nullOnDelete();
            $table->foreignId('cita_id')->nullable()->after('user_id')->constrained('citas')->nullOnDelete();
        });

        DB::statement("ALTER TABLE movimientos_stock MODIFY COLUMN tipo ENUM('entrada', 'salida', 'ajuste', 'traspaso') NOT NULL");

        Schema::table('ventas', function (Blueprint $table) {
            $table->foreignId('cabina_id')->nullable()->after('cita_id')->constrained('cabinas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cabina_id');
        });

        DB::table('movimientos_stock')->where('tipo', 'traspaso')->update(['tipo' => 'ajuste']);
        DB::statement("ALTER TABLE movimientos_stock MODIFY COLUMN tipo ENUM('entrada', 'salida', 'ajuste') NOT NULL");

        Schema::table('movimientos_stock', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cita_id');
            $table->dropConstrainedForeignId('cabina_destino_id');
            $table->dropConstrainedForeignId('cabina_id');
        });

        Schema::dropIfExists('producto_stocks');
    }
};
