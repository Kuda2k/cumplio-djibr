<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Anti-replay: cada `jti` del ticket se usa una sola vez (PLAN §5.6). */
    public function up(): void
    {
        Schema::create('djibr_tickets_usados', function (Blueprint $table) {
            $table->string('jti', 64)->primary();
            $table->bigInteger('entidad_id');
            $table->bigInteger('usuario_core_id');
            $table->timestampTz('exp');
            $table->timestampTz('usado_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('djibr_tickets_usados');
    }
};
