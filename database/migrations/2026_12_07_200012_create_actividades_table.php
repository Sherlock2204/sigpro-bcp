<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actividades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('solicitudes')->cascadeOnDelete();
            $table->foreignId('paso_proceso_id')->nullable()->constrained('pasos_proceso')->nullOnDelete();
            $table->string('tipo', 30);
            $table->string('titulo', 160);
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fecha_limite');
            $table->string('estado', 20)->default('pendiente');
            $table->timestamp('completada_en')->nullable();
            $table->foreignId('completada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('observacion')->nullable();
            $table->timestamps();

            $table->index(['estado', 'fecha_limite']);
            $table->index(['responsable_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actividades');
    }
};
