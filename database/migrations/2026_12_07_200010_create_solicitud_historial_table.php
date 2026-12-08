<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitud_historial', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('solicitud_id')->constrained('solicitudes')->restrictOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_tipo', 20)->default('usuario');
            $table->string('estado_anterior', 30)->nullable();
            $table->string('estado_nuevo', 30);
            $table->text('comentario');
            $table->json('metadata')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['solicitud_id', 'created_at']);
        });

        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::unprepared("
                CREATE TRIGGER trg_solicitud_historial_no_update
                BEFORE UPDATE ON solicitud_historial
                FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'solicitud_historial es inmutable (solo inserciones)'
            ");
            DB::unprepared("
                CREATE TRIGGER trg_solicitud_historial_no_delete
                BEFORE DELETE ON solicitud_historial
                FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'solicitud_historial es inmutable (solo inserciones)'
            ");
        } elseif ($driver === 'sqlite') {
            DB::unprepared("
                CREATE TRIGGER trg_solicitud_historial_no_update
                BEFORE UPDATE ON solicitud_historial
                BEGIN
                    SELECT RAISE(ABORT, 'solicitud_historial es inmutable (solo inserciones)');
                END
            ");
            DB::unprepared("
                CREATE TRIGGER trg_solicitud_historial_no_delete
                BEFORE DELETE ON solicitud_historial
                BEGIN
                    SELECT RAISE(ABORT, 'solicitud_historial es inmutable (solo inserciones)');
                END
            ");
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'sqlite'], true)) {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_solicitud_historial_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_solicitud_historial_no_delete');
        }

        Schema::dropIfExists('solicitud_historial');
    }
};
