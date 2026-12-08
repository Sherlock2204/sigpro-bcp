<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriaProceso extends Model
{
    use HasFactory;

    protected $table = 'categorias_proceso';

    protected $fillable = [
        'nombre',
        'descripcion',
    ];

    public function procesos(): HasMany
    {
        return $this->hasMany(Proceso::class, 'categoria_id');
    }
}
