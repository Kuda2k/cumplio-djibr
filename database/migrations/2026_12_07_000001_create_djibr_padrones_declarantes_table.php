<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('djibr_padrones_declarantes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entidad_id')->constrained('djibr_entidades')->cascadeOnDelete();
            $table->smallInteger('anio');
            $table->date('fecha_corte');
            $table->string('archivo_path');
            $table->char('archivo_sha256', 64);
            $table->jsonb('filas');
            $table->unsignedInteger('excluidas');
            $table->timestampTz('created_at');
            $table->unique(['entidad_id', 'anio', 'fecha_corte', 'archivo_sha256'], 'djibr_padron_version_unica');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('djibr_padrones_declarantes');
    }
};
