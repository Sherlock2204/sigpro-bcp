<?php

namespace App\Models;

use App\Enums\Canal;
use App\Enums\EstadoSolicitud;
use App\Enums\ResultadoMotor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Solicitud extends Model
{
    use HasFactory;

    protected $table = 'solicitudes';

    protected $fillable = [
        'codigo',
        'proceso_id',
        'cliente_id',
        'producto_id',
        'canal',
        'agencia_id',
        'registrado_por',
        'analista_id',
        'monto',
        'plazo_meses',
        'cuota_estimada',
        'score_consultado',
        'documentos_completos',
        'estado',
        'resultado_motor',
        'requiere_senior',
        'aprobacion_automatica',
        'fecha_registro',
        'fecha_limite',
        'fecha_inicio_evaluacion',
        'fecha_decision',
        'fecha_desembolso',
        'en_plazo',
        'motivo_rechazo',
    ];

    protected function casts(): array
    {
        return [
            'canal' => Canal::class,
            'estado' => EstadoSolicitud::class,
            'resultado_motor' => ResultadoMotor::class,
            'monto' => 'decimal:2',
            'plazo_meses' => 'integer',
            'cuota_estimada' => 'decimal:2',
            'score_consultado' => 'integer',
            'documentos_completos' => 'boolean',
            'requiere_senior' => 'boolean',
            'aprobacion_automatica' => 'boolean',
            'fecha_registro' => 'datetime',
            'fecha_limite' => 'datetime',
            'fecha_inicio_evaluacion' => 'datetime',
            'fecha_decision' => 'datetime',
            'fecha_desembolso' => 'datetime',
            'en_plazo' => 'boolean',
        ];
    }

    public function proceso(): BelongsTo
    {
        return $this->belongsTo(Proceso::class, 'proceso_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function agencia(): BelongsTo
    {
        return $this->belongsTo(Agencia::class, 'agencia_id');
    }

    public function registrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function analista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'analista_id');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(SolicitudHistorial::class, 'solicitud_id')->orderBy('created_at');
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoSolicitud::class, 'solicitud_id');
    }

    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class, 'solicitud_id');
    }

    public function evaluacionesMotor(): HasMany
    {
        return $this->hasMany(EvaluacionMotor::class, 'solicitud_id')->latest('created_at');
    }

    public function aprobaciones(): HasMany
    {
        return $this->hasMany(Aprobacion::class, 'solicitud_id')->latest('created_at');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVencidas(Builder $query): Builder
    {
        return $query
            ->whereIn('estado', [
                EstadoSolicitud::Registrada->value,
                EstadoSolicitud::EnEvaluacion->value,
                EstadoSolicitud::Observada->value,
                EstadoSolicitud::Subsanada->value,
            ])
            ->where('fecha_limite', '<', now());
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeDeAgencia(Builder $query, ?int $agenciaId): Builder
    {
        return $query->where(function (Builder $q) use ($agenciaId): void {
            if ($agenciaId !== null) {
                $q->where('agencia_id', $agenciaId);
            }
            $q->orWhereIn('canal', [Canal::Web->value, Canal::Movil->value]);
        });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAsignadasA(Builder $query, int $userId): Builder
    {
        return $query->where('analista_id', $userId);
    }

    public function estaVencida(): bool
    {
        return ! $this->estado->esTerminal()
            && $this->estado !== EstadoSolicitud::Aprobada
            && $this->fecha_limite?->isPast();
    }
}
