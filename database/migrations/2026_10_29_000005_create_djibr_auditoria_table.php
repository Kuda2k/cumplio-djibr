<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Acciones: INGRESO, ACCESO_DENEGADO, CARGA_CREADA, CARGA_REEMPLAZADA, CARGA_MOVIDA, CARGA_ELIMINADA,
     * REPORTE_PDF, FERIADO_CREADO, FERIADO_EDITADO, FERIADO_ELIMINADO (PLAN §5.5).
     * `detalle` nunca lleva nombres ni DNI. entidad_id y usuario_core_id son nulos si el ticket era inválido.
     */
    public function up(): void
    {
        Schema::create('djibr_auditoria', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('entidad_id')->nullable();
            $table->bigInteger('usuario_core_id')->nullable();
            $table->string('accion', 40);
            $table->jsonb('detalle')->default('{}');
            $table->ipAddress('ip')->nullable(); // inet en PostgreSQL
            $table->string('user_agent', 255)->nullable();
            $table->timestampTz('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('djibr_auditoria');
    }
};
