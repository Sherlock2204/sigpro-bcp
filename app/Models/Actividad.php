<?php

namespace App\Models;

use App\Enums\EstadoActividad;
use App\Enums\TipoActividad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Actividad extends Model
{
    use HasFactory;

    protected $table = 'actividades';

    protected $fillable = [
        'solicitud_id',
        'paso_proceso_id',
        'tipo',
        'titulo',
        'responsable_id',
        'fecha_limite',
        'estado',
        'completada_en',
        'completada_por',
        'observacion',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoActividad::class,
            'estado' => EstadoActividad::class,
            'fecha_limite' => 'datetime',
            'completada_en' => 'datetime',
        ];
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class, 'solicitud_id');
    }

    public function pasoProceso(): BelongsTo
    {
        return $this->belongsTo(PasoProceso::class, 'paso_proceso_id');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function completador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completada_por');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVencidas(Builder $query): Builder
    {
        return $query
            ->whereIn('estado', [
                EstadoActividad::Pendiente->value,
                EstadoActividad::EnProgreso->value,
            ])
            ->where('fecha_limite', '<', now());
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAsignadasA(Builder $query, int $userId): Builder
    {
        return $query->where('responsable_id', $userId);
    }

    public function estaVencida(): bool
    {
        return in_array($this->estado, [EstadoActividad::Pendiente, EstadoActividad::EnProgreso], true)
            && $this->fecha_limite?->isPast();
    }
}
