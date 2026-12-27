<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracion_empresa', function (Blueprint $table) {
            $table->time('hora_apertura')->nullable()->default('09:00:00')->change();
            $table->time('hora_cierre')->nullable()->default('20:00:00')->change();
        });
    }

    public function down(): void
    {
        Schema::table('configuracion_empresa', function (Blueprint $table) {
            $table->time('hora_apertura')->nullable(false)->default('09:00:00')->change();
            $table->time('hora_cierre')->nullable(false)->default('20:00:00')->change();
        });
    }
};
