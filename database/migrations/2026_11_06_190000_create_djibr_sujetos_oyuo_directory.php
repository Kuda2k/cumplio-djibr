<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('F41A solo PostgreSQL.');
        }
        foreach (['djibr_entidades', 'djibr_registros', 'djibr_cargas'] as $tabla) {
            if (!Schema::hasTable($tabla)) {
                throw new RuntimeException('F41A falta tabla: '.$tabla);
            }
        }
        if (Schema::hasTable('djibr_sujetos_oyuo') || Schema::hasTable('djibr_sujetos_oyuo_historial')) {
            throw new RuntimeException('F41A detecta tablas existentes: no sobrescribir.');
        }

        Schema::create('djibr_sujetos_oyuo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('entidad_id');
            $table->string('dni', 20);
            $table->string('cargo', 400);
            $table->string('cargo_clave', 400);
            $table->string('nombre', 250);
            $table->unsignedBigInteger('oyuo_core_id')->nullable(); // Referencia externa: NO FK local a CORE.
            $table->date('fecha_inicio_referencia')->nullable(); // No forma parte de la clave aprobada.
            $table->timestampsTz();
            $table->unique(['entidad_id', 'dni', 'cargo_clave'], 'djibr_sujetos_oyuo_identidad_uq');
            $table->index(['entidad_id', 'oyuo_core_id'], 'djibr_sujetos_oyuo_core_idx');
            $table->foreign('entidad_id', 'djibr_sujetos_oyuo_entidad_fk')->references('id')->on('djibr_entidades')->restrictOnDelete();
        });
        Schema::create('djibr_sujetos_oyuo_historial', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sujeto_oyuo_id');
            $table->unsignedBigInteger('entidad_id');
            $table->unsignedBigInteger('oyuo_core_id_anterior')->nullable();
            $table->unsignedBigInteger('oyuo_core_id_nuevo')->nullable();
            $table->unsignedBigInteger('usuario_core_id')->nullable();
            $table->string('motivo', 120);
            $table->timestampTz('created_at')->useCurrent();
            $table->foreign('sujeto_oyuo_id', 'djibr_sujetos_oyuo_hist_sujeto_fk')->references('id')->on('djibr_sujetos_oyuo')->restrictOnDelete();
            $table->index(['entidad_id', 'sujeto_oyuo_id', 'created_at'], 'djibr_sujetos_oyuo_hist_idx');
        });
        DB::statement("ALTER TABLE djibr_sujetos_oyuo ADD CONSTRAINT djibr_sujetos_oyuo_dni_chk CHECK (btrim(dni) <> '')");
        DB::statement("ALTER TABLE djibr_sujetos_oyuo ADD CONSTRAINT djibr_sujetos_oyuo_cargo_chk CHECK (btrim(cargo_clave) <> '')");
    }

    public function down(): void
    {
        // Solo si se autoriza manualmente la reversión de BD tras auditar los datos.
        Schema::dropIfExists('djibr_sujetos_oyuo_historial');
        Schema::dropIfExists('djibr_sujetos_oyuo');
    }
};
