<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Calendario nacional por año. Separado de los feriados individuales.
 * Permite crear la tarjeta con 0 feriados, sin insertar fechas ficticias.
 * No altera dji_feriados ni sus históricos: las fechas nacionales siguen siendo
 * dji_feriados.entidad_id IS NULL. El modelo operativo no interviene.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dji_calendarios_nacionales', function (Blueprint $table): void {
            $table->unsignedSmallInteger('anio')->primary();
            $table->unsignedBigInteger('creado_por')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        // Solo ejecutar rollback explícito después de respaldar esta tabla.
        Schema::dropIfExists('dji_calendarios_nacionales');
    }
};
