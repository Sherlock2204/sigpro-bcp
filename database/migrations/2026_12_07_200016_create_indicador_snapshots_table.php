<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indicador_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->string('indicador', 60);
            $table->string('periodo_tipo', 20);
            $table->date('periodo_inicio');
            $table->date('periodo_fin');
            $table->string('dimension', 30);
            $table->string('dimension_valor', 80)->default('');
            $table->decimal('valor', 12, 4);
            $table->unsignedInteger('muestra')->default(0);
            $table->timestamp('calculado_en');
            $table->timestamps();

            $table->unique(
                ['indicador', 'periodo_tipo', 'periodo_inicio', 'dimension', 'dimension_valor'],
                'uq_indicador_snapshot',
            );
            $table->index(['periodo_tipo', 'dimension']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indicador_snapshots');
    }
};
