<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Calendario nacional por año. Separado de los feriados individuales.
 * Permite crear la tarjeta con 0 feriados, sin insertar fechas ficticias.
 * No altera djibr_feriados ni sus históricos: las fechas nacionales siguen siendo
 * djibr_feriados.entidad_id IS NULL. El modelo operativo no interviene.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('djibr_calendarios_nacionales', function (Blueprint $table): void {
            $table->unsignedSmallInteger('anio')->primary();
            $table->unsignedBigInteger('creado_por')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        // Solo ejecutar rollback explícito después de respaldar esta tabla.
        Schema::dropIfExists('djibr_calendarios_nacionales');
    }
};
