<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    use HasFactory;

    protected $table = 'productos';

    protected $fillable = [
        'codigo',
        'nombre',
        'tasa_referencial_anual',
        'sla_horas',
        'monto_min',
        'monto_max',
        'plazo_max_meses',
        'documentos_requeridos',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'tasa_referencial_anual' => 'decimal:2',
            'sla_horas' => 'integer',
            'monto_min' => 'decimal:2',
            'monto_max' => 'decimal:2',
            'plazo_max_meses' => 'integer',
            'documentos_requeridos' => 'array',
            'activo' => 'boolean',
        ];
    }

    public function solicitudes(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'producto_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }
}
