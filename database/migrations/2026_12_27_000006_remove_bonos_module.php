<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Limpiar textos históricos que referencian bonos en citas y ventas
        if (Schema::hasTable('citas')) {
            DB::table('citas')
                ->where('notas', 'like', 'Sesión vinculada al bono %')
                ->update(['notas' => null]);
        }

        if (Schema::hasTable('venta_items')) {
            $items = DB::table('venta_items')
                ->where('descripcion', 'like', '%(Bono %')
                ->get(['id', 'descripcion']);

            foreach ($items as $it) {
                $limpia = trim(preg_replace('/\s*\(Bono\s+[^)]+\)\s*/i', ' ', (string) $it->descripcion) ?? (string) $it->descripcion);
                DB::table('venta_items')->where('id', $it->id)->update(['descripcion' => $limpia]);
            }

            DB::table('venta_items')
                ->where('tipo', 'bono')
                ->update(['tipo' => 'otro']);

            DB::statement("ALTER TABLE venta_items MODIFY COLUMN tipo ENUM('servicio','producto','otro') NOT NULL");
        }

        // 2. Quitar columna citas.bono_id y su clave foránea
        if (Schema::hasTable('citas') && Schema::hasColumn('citas', 'bono_id')) {
            $fkExiste = DB::select("
                SELECT CONSTRAINT_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'citas'
                  AND COLUMN_NAME = 'bono_id'
                  AND REFERENCED_TABLE_NAME IS NOT NULL
            ");

            Schema::table('citas', function (Blueprint $table) use ($fkExiste) {
                foreach ($fkExiste as $fk) {
                    $table->dropForeign($fk->CONSTRAINT_NAME);
                }
                $table->dropColumn('bono_id');
            });
        }

        // 3. Eliminar tablas del módulo de bonos en orden de dependencias FK
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('bono_consumos');
        Schema::dropIfExists('bonos');
        Schema::dropIfExists('bonos_plantillas');
        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        if (Schema::hasTable('venta_items')) {
            DB::statement("ALTER TABLE venta_items MODIFY COLUMN tipo ENUM('servicio','producto','bono','otro') NOT NULL");
        }
    }
};
