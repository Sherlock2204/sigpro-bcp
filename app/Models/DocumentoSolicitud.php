<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentoSolicitud extends Model
{
    use HasFactory;

    protected $table = 'documentos_solicitud';

    protected $fillable = [
        'solicitud_id',
        'tipo',
        'nombre_original',
        'ruta',
        'mime',
        'tamano',
        'subido_por',
    ];

    protected function casts(): array
    {
        return [
            'tamano' => 'integer',
        ];
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class, 'solicitud_id');
    }

    public function cargador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subido_por');
    }
}
