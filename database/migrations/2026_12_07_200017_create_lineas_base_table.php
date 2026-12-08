<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lineas_base', function (Blueprint $table): void {
            $table->id();
            $table->string('indicador', 60)->unique();
            $table->string('nombre', 140);
            $table->decimal('valor', 12, 4);
            $table->string('unidad', 20);
            $table->string('sentido', 20);
            $table->boolean('es_supuesto')->default(true);
            $table->string('fuente', 255)->nullable();
            $table->foreignId('actualizado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lineas_base');
    }
};
