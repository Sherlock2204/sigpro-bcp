<?php

namespace App\Models;

use App\Enums\TipoDocumento;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    use HasFactory;

    protected $table = 'clientes';

    protected $fillable = [
        'tipo_documento',
        'documento',
        'nombres',
        'razon_social',
        'telefono',
        'email',
        'direccion',
        'ingreso_mensual',
        'score_crediticio',
        'fecha_nacimiento',
    ];

    protected function casts(): array
    {
        return [
            'tipo_documento' => TipoDocumento::class,
            'telefono' => 'encrypted',
            'email' => 'encrypted',
            'direccion' => 'encrypted',
            'ingreso_mensual' => 'encrypted',
            'score_crediticio' => 'integer',
            'fecha_nacimiento' => 'date',
        ];
    }

    public function solicitudes(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'cliente_id');
    }

    public function ingresoMensualNumerico(): float
    {
        return (float) ($this->ingreso_mensual ?? 0);
    }
}
