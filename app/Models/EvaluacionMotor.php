<?php

namespace App\Models;

use App\Enums\ResultadoMotor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluacionMotor extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'evaluaciones_motor';

    protected $fillable = [
        'solicitud_id',
        'resultado',
        'reglas_disparadas',
        'contexto',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'resultado' => ResultadoMotor::class,
            'reglas_disparadas' => 'array',
            'contexto' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class, 'solicitud_id');
    }
}
