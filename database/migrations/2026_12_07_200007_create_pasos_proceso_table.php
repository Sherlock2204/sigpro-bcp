<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pasos_proceso', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proceso_id')->constrained('procesos')->cascadeOnDelete();
            $table->unsignedSmallInteger('orden');
            $table->string('nombre', 160);
            $table->text('descripcion')->nullable();
            $table->string('rol_responsable', 60);
            $table->text('entradas')->nullable();
            $table->text('salidas')->nullable();
            $table->unsignedInteger('sla_horas')->default(0);
            $table->boolean('automatizado')->default(false);
            $table->text('situacion_as_is')->nullable();
            $table->text('mejora_to_be')->nullable();
            $table->timestamps();

            $table->index(['proceso_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pasos_proceso');
    }
};
