<?php

namespace App\Services;

use App\Enums\Canal;
use App\Enums\DecisionAprobacion;
use App\Enums\EstadoActividad;
use App\Enums\EstadoSolicitud;
use App\Enums\ResultadoMotor;
use App\Enums\TipoActividad;
use App\Exceptions\TransicionInvalidaException;
use App\Models\Actividad;
use App\Models\Aprobacion;
use App\Models\Cliente;
use App\Models\DocumentoSolicitud;
use App\Models\PasoProceso;
use App\Models\Proceso;
use App\Models\Producto;
use App\Models\Solicitud;
use App\Models\SolicitudHistorial;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SolicitudService
{
    public function __construct(
        private readonly CodigoSolicitudService $codigoService,
        private readonly ConsultaRiesgoService $riesgoService,
        private readonly AsignacionService $asignacionService,
        private readonly MotorReglasService $motorReglasService,
    ) {}

    /**
     * Registra una nueva solicitud en estado Registrada dentro de una transacción.
     *
     * @param  array<string, mixed>  $datos
     * @param  array<int, array{tipo: string, archivo: UploadedFile}>  $documentosSubidos
     */
    public function registrar(
        array $datos,
        ?User $actor = null,
        array $documentosSubidos = [],
        ?string $ip = null,
    ): Solicitud {
        return DB::transaction(function () use ($datos, $actor, $documentosSubidos, $ip): Solicitud {
            $cliente = $this->resolverCliente($datos);
            $producto = Producto::findOrFail($datos['producto_id']);
            $proceso = isset($datos['proceso_id'])
                ? Proceso::findOrFail($datos['proceso_id'])
                : Proceso::where('codigo', 'MP-02')->firstOrFail();

            $ahora = now();
            $canal = $datos['canal'] instanceof Canal ? $datos['canal'] : Canal::from((string) $datos['canal']);
            $monto = (float) $datos['monto'];
            $plazoMeses = (int) $datos['plazo_meses'];

            $codigo = $this->codigoService->generar((int) $ahora->year);
            $score = $this->riesgoService->consultarScore($cliente);
            $cuota = $this->riesgoService->calcularCuotaMensual(
                $monto,
                (float) $producto->tasa_referencial_anual,
                $plazoMeses,
            );

            $agenciaId = $canal === Canal::Agencia
                ? ($datos['agencia_id'] ?? $actor?->agencia_id)
                : null;

            $solicitud = Solicitud::create([
                'codigo' => $codigo,
                'proceso_id' => $proceso->id,
                'cliente_id' => $cliente->id,
                'producto_id' => $producto->id,
                'canal' => $canal,
                'agencia_id' => $agenciaId,
                'registrado_por' => $actor?->id,
                'monto' => $monto,
                'plazo_meses' => $plazoMeses,
                'cuota_estimada' => $cuota,
                'score_consultado' => $score,
                'documentos_completos' => (bool) ($datos['documentos_completos'] ?? false),
                'estado' => EstadoSolicitud::Registrada,
                'requiere_senior' => false,
                'aprobacion_automatica' => false,
                'fecha_registro' => $ahora,
                'fecha_limite' => $ahora->copy()->addHours((int) $producto->sla_horas),
            ]);

            if ($documentosSubidos !== []) {
                $this->guardarDocumentos($solicitud, $documentosSubidos, $actor);
                $this->recalcularDocumentosCompletos($solicitud);
            } elseif (! empty($datos['documentos_declarados']) && is_array($datos['documentos_declarados'])) {
                $requeridos = $producto->documentos_requeridos ?? [];
                $faltantes = array_diff($requeridos, $datos['documentos_declarados']);
                $solicitud->update(['documentos_completos' => count($faltantes) === 0 && count($requeridos) > 0]);
            }

            SolicitudHistorial::create([
                'solicitud_id' => $solicitud->id,
                'usuario_id' => $actor?->id,
                'actor_tipo' => $actor ? 'usuario' : 'sistema',
                'estado_anterior' => null,
                'estado_nuevo' => EstadoSolicitud::Registrada->value,
                'comentario' => $datos['comentario_inicial'] ?? "Solicitud registrada por canal {$canal->label()}.",
                'metadata' => [
                    'canal' => $canal->value,
                    'producto' => $producto->codigo,
                    'monto' => $monto,
                ],
                'ip' => $ip,
                'created_at' => $ahora,
            ]);

            $this->crearActividadesIniciales($solicitud);

            return $solicitud->fresh(['cliente', 'producto', 'agencia', 'actividades', 'historial']);
        });
    }

    /**
     * Único punto autorizado para cambiar el estado de una solicitud.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function cambiarEstado(
        Solicitud $solicitud,
        EstadoSolicitud $nuevo,
        ?User $actor,
        string $comentario,
        array $metadata = [],
        ?string $ip = null,
    ): Solicitud {
        return DB::transaction(function () use ($solicitud, $nuevo, $actor, $comentario, $metadata, $ip): Solicitud {
            /** @var Solicitud $locked */
            $locked = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            $anterior = $locked->estado;

            if (! $anterior->puedeTransicionarA($nuevo)) {
                throw new TransicionInvalidaException($anterior, $nuevo);
            }

            $ahora = now();
            $locked->estado = $nuevo;
            $this->actualizarFechasDerivadas($locked, $nuevo, $ahora, $metadata);
            $locked->save();

            SolicitudHistorial::create([
                'solicitud_id' => $locked->id,
                'usuario_id' => $actor?->id,
                'actor_tipo' => $actor ? 'usuario' : 'sistema',
                'estado_anterior' => $anterior->value,
                'estado_nuevo' => $nuevo->value,
                'comentario' => $comentario,
                'metadata' => $metadata,
                'ip' => $ip,
                'created_at' => $ahora,
            ]);

            $this->sincronizarActividades($locked, $nuevo, $actor, $ahora);

            return $locked->fresh();
        });
    }

    /**
     * Evalúa una solicitud Registrada mediante el Motor de Reglas (BRMS) y aplica el enrutamiento automático.
     */
    public function procesarConMotor(
        Solicitud $solicitud,
        ?User $actor = null,
        ?string $ip = null,
    ): Solicitud {
        return DB::transaction(function () use ($solicitud, $actor, $ip): Solicitud {
            /** @var Solicitud $locked */
            $locked = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();

            $evaluacion = $this->motorReglasService->evaluar($locked);
            $resultado = $evaluacion->resultado;
            $ganadora = $evaluacion->reglas_disparadas['ganadora'] ?? null;
            $etiquetaRegla = $ganadora
                ? "{$ganadora['grupo']} ({$ganadora['nombre']})"
                : 'Regla por defecto';

            $locked->resultado_motor = $resultado;
            $locked->save();

            if ($resultado === ResultadoMotor::Observar) {
                return $this->cambiarEstado(
                    $locked,
                    EstadoSolicitud::Observada,
                    null,
                    "Observada automáticamente por motor de reglas — {$etiquetaRegla}.",
                    ['evaluacion_motor_id' => $evaluacion->id, 'resultado_motor' => $resultado->value],
                    $ip,
                );
            }

            if ($resultado === ResultadoMotor::AprobacionAutomatica) {
                $locked->aprobacion_automatica = true;
                $locked->requiere_senior = false;
                $locked->save();

                $enEval = $this->cambiarEstado(
                    $locked,
                    EstadoSolicitud::EnEvaluacion,
                    null,
                    "Evaluación iniciada por motor de reglas — {$etiquetaRegla}.",
                    ['evaluacion_motor_id' => $evaluacion->id, 'resultado_motor' => $resultado->value],
                    $ip,
                );

                $comentarioAuto = "Aprobación automática otorgada por motor de reglas — {$etiquetaRegla}.";

                $aprobada = $this->cambiarEstado(
                    $enEval,
                    EstadoSolicitud::Aprobada,
                    null,
                    $comentarioAuto,
                    ['evaluacion_motor_id' => $evaluacion->id, 'aprobacion_automatica' => true],
                    $ip,
                );

                Aprobacion::create([
                    'solicitud_id' => $aprobada->id,
                    'usuario_id' => null,
                    'origen' => 'motor',
                    'decision' => DecisionAprobacion::Aprobar,
                    'comentario' => $comentarioAuto,
                    'evaluacion_motor_id' => $evaluacion->id,
                    'created_at' => now(),
                ]);

                return $aprobada->fresh(['aprobaciones', 'evaluacionesMotor', 'actividades', 'historial']);
            }

            $requiereSenior = $resultado === ResultadoMotor::DerivarSenior;

            return $this->enviarAEvaluacion(
                $locked,
                $actor,
                requiereSenior: $requiereSenior,
                comentario: $requiereSenior
                    ? "Derivada a analista senior por motor de reglas — {$etiquetaRegla}."
                    : "Enviada a evaluación manual — {$etiquetaRegla}.",
                ip: $ip,
            );
        });
    }

    /**
     * Envía una solicitud Registrada a evaluación y asigna un analista por menor carga.
     */
    public function enviarAEvaluacion(
        Solicitud $solicitud,
        ?User $actor = null,
        bool $requiereSenior = false,
        ?string $comentario = null,
        ?string $ip = null,
    ): Solicitud {
        return DB::transaction(function () use ($solicitud, $actor, $requiereSenior, $comentario, $ip): Solicitud {
            /** @var Solicitud $locked */
            $locked = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();

            if ($locked->analista_id === null) {
                $analista = $this->asignacionService->asignarAnalista($requiereSenior, $locked->registrado_por);
                $locked->analista_id = $analista?->id;
            }

            $locked->requiere_senior = $requiereSenior;
            $locked->save();

            return $this->cambiarEstado(
                $locked,
                EstadoSolicitud::EnEvaluacion,
                $actor,
                $comentario ?? 'Solicitud enviada a evaluación de riesgos.',
                ['requiere_senior' => $requiereSenior, 'analista_id' => $locked->analista_id],
                $ip,
            );
        });
    }

    /**
     * Subsana una solicitud Observada (con carga opcional de documentos).
     *
     * @param  array<int, array{tipo: string, archivo: UploadedFile}>  $documentosSubidos
     */
    public function subsanar(
        Solicitud $solicitud,
        User $actor,
        string $comentario,
        array $documentosSubidos = [],
        bool $marcarDocumentosCompletos = false,
        ?string $ip = null,
    ): Solicitud {
        return DB::transaction(function () use ($solicitud, $actor, $comentario, $documentosSubidos, $marcarDocumentosCompletos, $ip): Solicitud {
            /** @var Solicitud $locked */
            $locked = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();

            if ($documentosSubidos !== []) {
                $this->guardarDocumentos($locked, $documentosSubidos, $actor);
                $this->recalcularDocumentosCompletos($locked);
            }

            if ($marcarDocumentosCompletos) {
                $locked->update(['documentos_completos' => true]);
            }

            $locked->refresh();

            // Reevaluar contexto con el motor para determinar si corresponde derivar a analista senior
            $evaluacion = $this->motorReglasService->evaluar($locked);
            $requiereSenior = $locked->requiere_senior
                || $evaluacion->resultado === ResultadoMotor::DerivarSenior;

            $locked->resultado_motor = $evaluacion->resultado;
            $locked->requiere_senior = $requiereSenior;

            if ($locked->analista_id === null || ($requiereSenior && ! $locked->analista?->can('aprobaciones.monto_alto'))) {
                $analista = $this->asignacionService->asignarAnalista(
                    $requiereSenior,
                    $locked->registrado_por,
                );
                $locked->analista_id = $analista?->id;
            }

            $locked->save();

            return $this->cambiarEstado(
                $locked,
                EstadoSolicitud::Subsanada,
                $actor,
                $comentario,
                [
                    'documentos_completos' => (bool) $locked->documentos_completos,
                    'requiere_senior' => $requiereSenior,
                    'evaluacion_motor_id' => $evaluacion->id,
                ],
                $ip,
            );
        });
    }

    public function desembolsar(
        Solicitud $solicitud,
        User $actor,
        string $comentario = 'Desembolso formalizado y ejecutado.',
        ?string $ip = null,
    ): Solicitud {
        return $this->cambiarEstado(
            $solicitud,
            EstadoSolicitud::Desembolsada,
            $actor,
            $comentario,
            [],
            $ip,
        );
    }

    public function reasignarAnalista(Solicitud $solicitud, User $nuevoAnalista): Solicitud
    {
        return DB::transaction(function () use ($solicitud, $nuevoAnalista): Solicitud {
            /** @var Solicitud $locked */
            $locked = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            $locked->update(['analista_id' => $nuevoAnalista->id]);

            $locked->actividades()
                ->where('tipo', TipoActividad::Evaluar->value)
                ->whereIn('estado', [EstadoActividad::Pendiente->value, EstadoActividad::EnProgreso->value])
                ->update(['responsable_id' => $nuevoAnalista->id]);

            return $locked->fresh(['analista']);
        });
    }

    /**
     * @param  array<int, array{tipo: string, archivo: UploadedFile}>  $documentosSubidos
     */
    public function guardarDocumentos(Solicitud $solicitud, array $documentosSubidos, ?User $actor): void
    {
        foreach ($documentosSubidos as $item) {
            /** @var UploadedFile $archivo */
            $archivo = $item['archivo'];
            $ruta = $archivo->store("solicitudes/{$solicitud->codigo}", 'local');

            DocumentoSolicitud::create([
                'solicitud_id' => $solicitud->id,
                'tipo' => $item['tipo'],
                'nombre_original' => $archivo->getClientOriginalName(),
                'ruta' => $ruta,
                'mime' => $archivo->getClientMimeType() ?? 'application/octet-stream',
                'tamano' => $archivo->getSize() ?: 0,
                'subido_por' => $actor?->id,
            ]);
        }
    }

    public function recalcularDocumentosCompletos(Solicitud $solicitud): bool
    {
        $solicitud->loadMissing('producto', 'documentos');
        $requeridos = $solicitud->producto?->documentos_requeridos ?? [];

        if ($requeridos === []) {
            $completo = true;
        } else {
            $tiposSubidos = $solicitud->documentos->pluck('tipo')->unique()->all();
            $faltantes = array_diff($requeridos, $tiposSubidos);
            $completo = count($faltantes) === 0;
        }

        $solicitud->update(['documentos_completos' => $completo]);

        return $completo;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function resolverCliente(array $datos): Cliente
    {
        if (! empty($datos['cliente_id'])) {
            return Cliente::findOrFail($datos['cliente_id']);
        }

        $documento = trim((string) ($datos['cliente']['documento'] ?? ''));

        $existente = Cliente::where('documento', $documento)->first();
        if ($existente !== null) {
            return $existente;
        }

        $c = $datos['cliente'];

        return Cliente::create([
            'tipo_documento' => $c['tipo_documento'],
            'documento' => $documento,
            'nombres' => $c['nombres'],
            'razon_social' => $c['razon_social'] ?? null,
            'telefono' => $c['telefono'] ?? null,
            'email' => $c['email'] ?? null,
            'direccion' => $c['direccion'] ?? null,
            'ingreso_mensual' => isset($c['ingreso_mensual']) ? (string) $c['ingreso_mensual'] : '3000',
            'score_crediticio' => (int) ($c['score_crediticio'] ?? 680),
            'fecha_nacimiento' => $c['fecha_nacimiento'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function actualizarFechasDerivadas(
        Solicitud $solicitud,
        EstadoSolicitud $nuevo,
        CarbonInterface $ahora,
        array $metadata,
    ): void {
        if ($nuevo === EstadoSolicitud::EnEvaluacion && $solicitud->fecha_inicio_evaluacion === null) {
            $solicitud->fecha_inicio_evaluacion = $ahora;
        }

        if (in_array($nuevo, [EstadoSolicitud::Aprobada, EstadoSolicitud::Rechazada], true)) {
            $solicitud->fecha_decision = $ahora;
            $solicitud->en_plazo = $solicitud->fecha_limite !== null
                ? $ahora->lessThanOrEqualTo($solicitud->fecha_limite)
                : true;

            if ($nuevo === EstadoSolicitud::Rechazada && ! empty($metadata['motivo_rechazo'])) {
                $solicitud->motivo_rechazo = (string) $metadata['motivo_rechazo'];
            }
        }

        if ($nuevo === EstadoSolicitud::Desembolsada) {
            $solicitud->fecha_desembolso = $ahora;
        }
    }

    private function crearActividadesIniciales(Solicitud $solicitud): void
    {
        $asesor = $this->asignacionService->asignarAsesor($solicitud);
        $pasoValidar = PasoProceso::where('proceso_id', $solicitud->proceso_id)->where('orden', 2)->first();
        $pasoRiesgo = PasoProceso::where('proceso_id', $solicitud->proceso_id)->where('orden', 3)->first();

        Actividad::create([
            'solicitud_id' => $solicitud->id,
            'paso_proceso_id' => $pasoValidar?->id,
            'tipo' => TipoActividad::ValidarDocumentos,
            'titulo' => "Validar expediente — {$solicitud->codigo}",
            'responsable_id' => $asesor?->id,
            'fecha_limite' => $solicitud->fecha_registro->copy()->addHours(max(2, (int) ($pasoValidar?->sla_horas ?? 2))),
            'estado' => $solicitud->documentos_completos
                ? EstadoActividad::Completada
                : EstadoActividad::Pendiente,
            'completada_en' => $solicitud->documentos_completos ? $solicitud->fecha_registro : null,
            'observacion' => $solicitud->documentos_completos ? 'Expediente completo al registrar.' : null,
        ]);

        Actividad::create([
            'solicitud_id' => $solicitud->id,
            'paso_proceso_id' => $pasoRiesgo?->id,
            'tipo' => TipoActividad::ConsultarRiesgo,
            'titulo' => "Consultar score crediticio — {$solicitud->codigo}",
            'responsable_id' => $asesor?->id,
            'fecha_limite' => $solicitud->fecha_registro->copy()->addHours(max(1, (int) ($pasoRiesgo?->sla_horas ?? 1))),
            'estado' => EstadoActividad::Completada,
            'completada_en' => $solicitud->fecha_registro,
            'observacion' => "Score consultado (simulado): {$solicitud->score_consultado}.",
        ]);
    }

    private function sincronizarActividades(
        Solicitud $solicitud,
        EstadoSolicitud $nuevo,
        ?User $actor,
        CarbonInterface $ahora,
    ): void {
        $estadosAbiertos = [EstadoActividad::Pendiente->value, EstadoActividad::EnProgreso->value];

        if ($nuevo === EstadoSolicitud::EnEvaluacion) {
            $solicitud->actividades()
                ->whereIn('tipo', [TipoActividad::ValidarDocumentos->value, TipoActividad::ConsultarRiesgo->value])
                ->whereIn('estado', $estadosAbiertos)
                ->update([
                    'estado' => EstadoActividad::Completada->value,
                    'completada_en' => $ahora,
                    'completada_por' => $actor?->id,
                ]);

            $pasoEvaluar = PasoProceso::where('proceso_id', $solicitud->proceso_id)->where('orden', 5)->first();

            Actividad::create([
                'solicitud_id' => $solicitud->id,
                'paso_proceso_id' => $pasoEvaluar?->id,
                'tipo' => TipoActividad::Evaluar,
                'titulo' => "Evaluar riesgo crediticio — {$solicitud->codigo}",
                'responsable_id' => $solicitud->analista_id,
                'fecha_limite' => $solicitud->fecha_limite,
                'estado' => EstadoActividad::Pendiente,
            ]);
        } elseif ($nuevo === EstadoSolicitud::Observada) {
            $solicitud->actividades()
                ->where('tipo', TipoActividad::Evaluar->value)
                ->whereIn('estado', $estadosAbiertos)
                ->update([
                    'estado' => EstadoActividad::Completada->value,
                    'completada_en' => $ahora,
                    'completada_por' => $actor?->id,
                ]);

            $asesor = $this->asignacionService->asignarAsesor($solicitud);

            Actividad::create([
                'solicitud_id' => $solicitud->id,
                'tipo' => TipoActividad::Subsanar,
                'titulo' => "Subsanar observaciones — {$solicitud->codigo}",
                'responsable_id' => $asesor?->id,
                'fecha_limite' => $ahora->copy()->addDays(min(3, (int) config('sigpro.dias_abandono', 10))),
                'estado' => EstadoActividad::Pendiente,
            ]);
        } elseif ($nuevo === EstadoSolicitud::Subsanada) {
            $solicitud->actividades()
                ->where('tipo', TipoActividad::Subsanar->value)
                ->whereIn('estado', $estadosAbiertos)
                ->update([
                    'estado' => EstadoActividad::Completada->value,
                    'completada_en' => $ahora,
                    'completada_por' => $actor?->id,
                ]);

            $pasoEvaluar = PasoProceso::where('proceso_id', $solicitud->proceso_id)->where('orden', 5)->first();

            Actividad::create([
                'solicitud_id' => $solicitud->id,
                'paso_proceso_id' => $pasoEvaluar?->id,
                'tipo' => TipoActividad::Evaluar,
                'titulo' => "Reevaluar solicitud subsanada — {$solicitud->codigo}",
                'responsable_id' => $solicitud->analista_id,
                'fecha_limite' => $solicitud->fecha_limite->isFuture()
                    ? $solicitud->fecha_limite
                    : $ahora->copy()->addHours(24),
                'estado' => EstadoActividad::Pendiente,
            ]);
        } elseif ($nuevo === EstadoSolicitud::Aprobada) {
            $solicitud->actividades()
                ->whereIn('estado', $estadosAbiertos)
                ->update([
                    'estado' => EstadoActividad::Completada->value,
                    'completada_en' => $ahora,
                    'completada_por' => $actor?->id,
                ]);

            $asesor = $this->asignacionService->asignarAsesor($solicitud);
            $pasoDesembolso = PasoProceso::where('proceso_id', $solicitud->proceso_id)->where('orden', 7)->first();

            Actividad::create([
                'solicitud_id' => $solicitud->id,
                'paso_proceso_id' => $pasoDesembolso?->id,
                'tipo' => TipoActividad::Desembolsar,
                'titulo' => "Ejecutar desembolso — {$solicitud->codigo}",
                'responsable_id' => $asesor?->id,
                'fecha_limite' => $ahora->copy()->addHours(max(8, (int) ($pasoDesembolso?->sla_horas ?? 8))),
                'estado' => EstadoActividad::Pendiente,
            ]);
        } elseif ($nuevo === EstadoSolicitud::Rechazada) {
            $solicitud->actividades()
                ->whereIn('estado', $estadosAbiertos)
                ->update([
                    'estado' => EstadoActividad::Cancelada->value,
                ]);
        } elseif ($nuevo === EstadoSolicitud::Desembolsada) {
            $solicitud->actividades()
                ->where('tipo', TipoActividad::Desembolsar->value)
                ->whereIn('estado', $estadosAbiertos)
                ->update([
                    'estado' => EstadoActividad::Completada->value,
                    'completada_en' => $ahora,
                    'completada_por' => $actor?->id,
                ]);
        }
    }
}
