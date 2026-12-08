<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reglas_evaluacion', function (Blueprint $table): void {
            $table->id();
            $table->string('grupo', 20);
            $table->string('nombre', 160);
            $table->string('campo', 40);
            $table->string('operador', 10);
            $table->string('valor', 120);
            $table->string('resultado', 40);
            $table->unsignedInteger('prioridad');
            $table->boolean('activa')->default(true);
            $table->timestamps();

            $table->index(['activa', 'prioridad']);
            $table->index('grupo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglas_evaluacion');
    }
};
