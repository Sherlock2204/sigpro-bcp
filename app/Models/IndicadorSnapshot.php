<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IndicadorSnapshot extends Model
{
    protected $table = 'indicador_snapshots';

    protected $fillable = [
        'indicador',
        'periodo_tipo',
        'periodo_inicio',
        'periodo_fin',
        'dimension',
        'dimension_valor',
        'valor',
        'muestra',
        'calculado_en',
    ];

    protected function casts(): array
    {
        return [
            'periodo_inicio' => 'date',
            'periodo_fin' => 'date',
            'valor' => 'decimal:4',
            'muestra' => 'integer',
            'calculado_en' => 'datetime',
        ];
    }
}
