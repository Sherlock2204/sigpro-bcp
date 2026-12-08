<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('agencia_id')->nullable()->after('password')->constrained('agencias')->nullOnDelete();
            $table->boolean('activo')->default(false)->after('agencia_id');
            $table->timestamp('ultimo_acceso_at')->nullable()->after('activo');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('agencia_id');
            $table->dropColumn(['activo', 'ultimo_acceso_at']);
        });
    }
};
