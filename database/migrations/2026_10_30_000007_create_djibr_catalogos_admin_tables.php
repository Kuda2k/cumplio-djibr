<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dos tablas del modelo administrativo real. No duplica djibr_auditoria del ZIP nuevo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('djibr_catalogos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 80)->unique();
            $table->string('nombre', 180);
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('djibr_catalogo_opciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalogo_id')->constrained('djibr_catalogos')->restrictOnDelete();
            $table->string('codigo', 80);
            $table->string('nombre', 180);
            $table->text('descripcion')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
            $table->unique(['catalogo_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('djibr_catalogo_opciones');
        Schema::dropIfExists('djibr_catalogos');
    }
};
