<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PasoProceso extends Model
{
    use HasFactory;

    protected $table = 'pasos_proceso';

    protected $fillable = [
        'proceso_id',
        'orden',
        'nombre',
        'descripcion',
        'rol_responsable',
        'entradas',
        'salidas',
        'sla_horas',
        'automatizado',
        'situacion_as_is',
        'mejora_to_be',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'sla_horas' => 'integer',
            'automatizado' => 'boolean',
        ];
    }

    public function proceso(): BelongsTo
    {
        return $this->belongsTo(Proceso::class, 'proceso_id');
    }

    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class, 'paso_proceso_id');
    }
}
