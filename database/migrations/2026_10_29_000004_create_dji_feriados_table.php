<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** `entidad_id` nulo = feriado global (PLAN §5.4). */
    public function up(): void
    {
        Schema::create('dji_feriados', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('entidad_id')->nullable();
            $table->date('fecha');
            $table->string('tipo', 40);
            $table->string('motivo', 200);
            $table->bigInteger('creado_por')->nullable();
            $table->timestampsTz();
        });

        // Índices únicos parciales: un global por fecha y un feriado de entidad por fecha.
        DB::statement('CREATE UNIQUE INDEX dji_feriados_global_fecha_unique ON dji_feriados (fecha) WHERE entidad_id IS NULL');
        DB::statement('CREATE UNIQUE INDEX dji_feriados_entidad_fecha_unique ON dji_feriados (entidad_id, fecha) WHERE entidad_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('dji_feriados');
    }
};
