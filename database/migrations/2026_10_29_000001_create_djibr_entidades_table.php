<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Espejo mínimo de la entidad del CORE (PLAN §5.1). El id ES el `entidad_id` del CORE. */
    public function up(): void
    {
        Schema::create('djibr_entidades', function (Blueprint $table) {
            $table->bigInteger('id')->primary();
            $table->string('nombre', 255);
            $table->string('siglas', 20)->nullable();
            $table->string('logo_url', 500)->nullable();
            $table->string('logo_cache_path', 255)->nullable();
            $table->string('tipo_entidad', 60)->nullable();
            $table->string('nivel_gobierno', 60)->nullable();
            $table->string('titular', 200)->nullable();
            $table->string('titular_cargo', 200)->nullable();
            $table->string('funcionario_responsable', 200)->nullable();
            $table->string('funcionario_responsable_cargo', 200)->nullable();
            $table->string('operador', 200)->nullable();
            $table->string('modelo_operativo', 120)->nullable();
            $table->string('modelo_operativo_nombre', 120)->nullable();
            $table->jsonb('anios_habilitados')->nullable();
            $table->timestampTz('ultimo_ingreso_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('djibr_entidades');
    }
};
