<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proceso extends Model
{
    use HasFactory;

    protected $table = 'procesos';

    protected $fillable = [
        'codigo',
        'nombre',
        'categoria_id',
        'dominio_togaf',
        'objetivo',
        'descripcion',
        'responsable_id',
        'version',
        'estado',
        'documento_path',
    ];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaProceso::class, 'categoria_id');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function pasos(): HasMany
    {
        return $this->hasMany(PasoProceso::class, 'proceso_id')->orderBy('orden');
    }

    public function solicitudes(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'proceso_id');
    }
}
