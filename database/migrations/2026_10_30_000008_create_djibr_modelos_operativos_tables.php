<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('djibr_modelos_operativos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 32)->unique();
            $table->string('denominacion', 255);
            $table->string('tipo_entidad', 120);
            $table->string('nivel_gobierno', 120);
            $table->string('estado', 20)->default('activo');
            $table->boolean('visible')->default(true);
            // Referencia informativa; no crea FK a una BD externa.
            $table->unsignedBigInteger('core_modelo_operativo_id')->nullable();
            $table->timestampTz('sincronizado_at')->nullable();
            $table->unsignedBigInteger('creado_por_core_id')->nullable();
            $table->unsignedBigInteger('actualizado_por_core_id')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->index(['estado', 'visible']);
        });

        Schema::create('djibr_modelo_operativo_periodos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modelo_operativo_id')->constrained('djibr_modelos_operativos')->restrictOnDelete();
            $table->unsignedSmallInteger('anio');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->unsignedSmallInteger('orden');
            $table->string('estado', 20)->default('activo');
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->index(['modelo_operativo_id', 'anio']);
        });
        // Garantiza un solo periodo ACTIVO por año, incluso con transacciones concurrentes.
        DB::statement('CREATE UNIQUE INDEX djibr_mop_modelo_anio_activo_ux ON djibr_modelo_operativo_periodos(modelo_operativo_id, anio) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('djibr_modelo_operativo_periodos');
        Schema::dropIfExists('djibr_modelos_operativos');
    }
};
