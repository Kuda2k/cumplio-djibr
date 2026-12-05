<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Filas del Excel de la Contraloría (PLAN §5.3). Se borran con su carga (cascade). */
    public function up(): void
    {
        Schema::create('djibr_registros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carga_id')->constrained('djibr_cargas')->cascadeOnDelete();
            $table->bigInteger('entidad_id'); // redundante a propósito: filtro y aislamiento
            $table->integer('numeral');
            $table->string('tipo_doc', 20);
            $table->string('dni', 15);
            $table->string('nombre', 200);
            $table->string('cargo', 400)->nullable();
            $table->string('tipo_firma', 30)->nullable();
            $table->string('oportunidad', 12);
            $table->string('oportunidad_raw', 40);
            $table->smallInteger('anio_presupuestal');
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_cese')->nullable();
            $table->date('fecha_presentacion')->nullable();
            $table->date('fecha_observacion')->nullable();
            $table->string('estado', 30);
            $table->string('estado_raw', 60);
            $table->string('rol', 60)->nullable();
            $table->string('dias_presentacion', 40)->nullable();
            $table->string('tipo_cese', 80)->nullable();
            $table->jsonb('fila_original');
            $table->timestampTz('created_at')->nullable();

            $table->index(['carga_id', 'oportunidad', 'estado']);
            $table->index(['entidad_id', 'dni']);
            $table->index(['entidad_id', 'anio_presupuestal', 'oportunidad']);
        });

        DB::statement("ALTER TABLE djibr_registros ADD CONSTRAINT djibr_registros_oportunidad_check CHECK (oportunidad IN ('INICIO', 'PERIODICA', 'CESE'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('djibr_registros');
    }
};
