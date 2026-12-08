<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 120);
            $table->decimal('tasa_referencial_anual', 6, 2);
            $table->unsignedInteger('sla_horas');
            $table->decimal('monto_min', 12, 2);
            $table->decimal('monto_max', 12, 2);
            $table->unsignedSmallInteger('plazo_max_meses');
            $table->json('documentos_requeridos');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
