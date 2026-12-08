<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table): void {
            $table->id();
            $table->string('tipo_documento', 10);
            $table->string('documento', 20)->unique();
            $table->string('nombres', 160);
            $table->string('razon_social', 180)->nullable();
            $table->text('telefono')->nullable();
            $table->text('email')->nullable();
            $table->text('direccion')->nullable();
            $table->text('ingreso_mensual')->nullable();
            $table->unsignedSmallInteger('score_crediticio')->default(650);
            $table->date('fecha_nacimiento')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
