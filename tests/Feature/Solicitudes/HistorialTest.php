<?php

use App\Enums\Canal;
use App\Enums\EstadoSolicitud;
use App\Models\CategoriaProceso;
use App\Models\Cliente;
use App\Models\Proceso;
use App\Models\Producto;
use App\Models\Solicitud;
use App\Models\SolicitudHistorial;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('crea registros de historial con UUID y bloquea actualizaciones y eliminaciones a nivel de modelo y BD', function () {
    $categoria = CategoriaProceso::create(['nombre' => 'Operativos']);
    $proceso = Proceso::create([
        'codigo' => 'MP-02',
        'nombre' => 'Evaluación Crediticia y Desembolso',
        'categoria_id' => $categoria->id,
        'dominio_togaf' => 'Negocio',
        'objetivo' => 'Evaluar solicitudes',
    ]);
    $producto = Producto::create([
        'codigo' => 'PRESTAMO_PERSONAL',
        'nombre' => 'Préstamo Personal',
        'tasa_referencial_anual' => 18.5,
        'sla_horas' => 48,
        'monto_min' => 1000,
        'monto_max' => 80000,
        'plazo_max_meses' => 60,
        'documentos_requeridos' => ['DNI'],
    ]);
    $cliente = Cliente::create([
        'tipo_documento' => 'DNI',
        'documento' => '70001122',
        'nombres' => 'María Torres',
        'telefono' => '999888777',
        'email' => 'maria@ejemplo.pe',
        'direccion' => 'Av. 28 de Julio 123, Huacho',
        'ingreso_mensual' => '4500.50',
        'score_crediticio' => 740,
    ]);

    // Verificar cifrado de campos sensibles y documento en texto plano para búsqueda
    $rawCliente = DB::table('clientes')->where('documento', '70001122')->first();
    expect($rawCliente)->not->toBeNull();
    expect($rawCliente->telefono)->not->toBe('999888777');
    expect($rawCliente->email)->not->toBe('maria@ejemplo.pe');
    expect($rawCliente->ingreso_mensual)->not->toBe('4500.50');
    expect($cliente->fresh()->telefono)->toBe('999888777');
    expect($cliente->fresh()->ingresoMensualNumerico())->toBe(4500.5);

    $solicitud = Solicitud::create([
        'codigo' => 'SOL-2026-0001',
        'proceso_id' => $proceso->id,
        'cliente_id' => $cliente->id,
        'producto_id' => $producto->id,
        'canal' => Canal::Web,
        'monto' => 4000,
        'plazo_meses' => 12,
        'estado' => EstadoSolicitud::Registrada,
        'fecha_registro' => now(),
        'fecha_limite' => now()->addHours(48),
    ]);

    $historial = SolicitudHistorial::create([
        'solicitud_id' => $solicitud->id,
        'actor_tipo' => 'sistema',
        'estado_anterior' => null,
        'estado_nuevo' => EstadoSolicitud::Registrada->value,
        'comentario' => 'Registro inicial de solicitud',
    ]);

    expect(Str::isUuid($historial->id))->toBeTrue();

    // Nivel de modelo (Eloquent)
    expect(fn () => $historial->update(['comentario' => 'Alterado']))
        ->toThrow(LogicException::class);

    expect(fn () => $historial->delete())
        ->toThrow(LogicException::class);

    // Nivel de base de datos (Triggers SQLite / MySQL)
    expect(fn () => DB::table('solicitud_historial')
        ->where('id', $historial->id)
        ->update(['comentario' => 'Alterado por SQL']))
        ->toThrow(QueryException::class);

    expect(fn () => DB::table('solicitud_historial')
        ->where('id', $historial->id)
        ->delete())
        ->toThrow(QueryException::class);
});
