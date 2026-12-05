<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Una carga por entidad, año y mes (PLAN §5.2). */
    public function up(): void
    {
        Schema::create('djibr_cargas', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('entidad_id')->index();
            $table->smallInteger('anio');
            $table->smallInteger('mes');
            $table->timestamp('fecha_corte');
            $table->timestamp('fecha_emision')->nullable();
            $table->string('entidad_reporte', 255);
            $table->string('periodo_reporte', 80)->nullable();
            $table->string('archivo_path', 255);
            $table->string('archivo_nombre', 255);
            $table->char('archivo_sha256', 64);
            $table->integer('archivo_bytes');
            $table->integer('total_registros');
            $table->jsonb('resumen');
            $table->bigInteger('usuario_core_id');
            $table->string('usuario_nombre', 200)->nullable();
            $table->timestampsTz();

            $table->foreign('entidad_id')->references('id')->on('djibr_entidades');
            $table->unique(['entidad_id', 'anio', 'mes']);
        });

        DB::statement('ALTER TABLE djibr_cargas ADD CONSTRAINT djibr_cargas_mes_check CHECK (mes BETWEEN 1 AND 12)');
        DB::statement('ALTER TABLE djibr_cargas ADD CONSTRAINT djibr_cargas_anio_check CHECK (anio BETWEEN 2019 AND 2100)');
    }

    public function down(): void
    {
        Schema::dropIfExists('djibr_cargas');
    }
};
