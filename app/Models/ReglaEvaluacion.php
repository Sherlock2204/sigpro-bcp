<?php

namespace App\Models;

use App\Enums\CampoRegla;
use App\Enums\OperadorRegla;
use App\Enums\ResultadoMotor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReglaEvaluacion extends Model
{
    use HasFactory;

    protected $table = 'reglas_evaluacion';

    protected $fillable = [
        'grupo',
        'nombre',
        'campo',
        'operador',
        'valor',
        'resultado',
        'prioridad',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'campo' => CampoRegla::class,
            'operador' => OperadorRegla::class,
            'resultado' => ResultadoMotor::class,
            'prioridad' => 'integer',
            'activa' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }
}
