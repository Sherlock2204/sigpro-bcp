<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LineaBase extends Model
{
    protected $table = 'lineas_base';

    protected $fillable = [
        'indicador',
        'nombre',
        'valor',
        'unidad',
        'sentido',
        'es_supuesto',
        'fuente',
        'actualizado_por',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:4',
            'es_supuesto' => 'boolean',
        ];
    }

    public function actualizador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actualizado_por');
    }
}
