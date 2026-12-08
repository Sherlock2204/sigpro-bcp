<?php

namespace App\Models;

use App\Enums\DecisionAprobacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class Aprobacion extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'aprobaciones';

    protected $fillable = [
        'solicitud_id',
        'usuario_id',
        'origen',
        'decision',
        'comentario',
        'evaluacion_motor_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'decision' => DecisionAprobacion::class,
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('aprobaciones es solo de inserción: no se permiten actualizaciones.');
        });

        static::deleting(function (): never {
            throw new LogicException('aprobaciones es solo de inserción: no se permiten eliminaciones.');
        });
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class, 'solicitud_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function evaluacionMotor(): BelongsTo
    {
        return $this->belongsTo(EvaluacionMotor::class, 'evaluacion_motor_id');
    }
}
