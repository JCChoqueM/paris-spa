<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bono_consumos', function (Blueprint $table) {
            $table->unique('cita_id', 'bono_consumos_cita_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('bono_consumos', function (Blueprint $table) {
            $table->dropUnique('bono_consumos_cita_id_unique');
        });
    }
};
