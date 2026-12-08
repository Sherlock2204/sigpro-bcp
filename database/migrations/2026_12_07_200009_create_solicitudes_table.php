<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 25)->unique();
            $table->foreignId('proceso_id')->constrained('procesos')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->string('canal', 20);
            $table->foreignId('agencia_id')->nullable()->constrained('agencias')->nullOnDelete();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('analista_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('monto', 12, 2);
            $table->unsignedSmallInteger('plazo_meses');
            $table->decimal('cuota_estimada', 12, 2)->nullable();
            $table->unsignedSmallInteger('score_consultado')->nullable();
            $table->boolean('documentos_completos')->default(false);
            $table->string('estado', 30);
            $table->string('resultado_motor', 40)->nullable();
            $table->boolean('requiere_senior')->default(false);
            $table->boolean('aprobacion_automatica')->default(false);
            $table->timestamp('fecha_registro');
            $table->timestamp('fecha_limite');
            $table->timestamp('fecha_inicio_evaluacion')->nullable();
            $table->timestamp('fecha_decision')->nullable();
            $table->timestamp('fecha_desembolso')->nullable();
            $table->boolean('en_plazo')->nullable();
            $table->string('motivo_rechazo', 120)->nullable();
            $table->timestamps();

            $table->index(['estado', 'fecha_limite']);
            $table->index(['analista_id', 'estado']);
            $table->index(['canal', 'fecha_registro']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes');
    }
};
