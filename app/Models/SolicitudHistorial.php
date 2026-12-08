<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class SolicitudHistorial extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'solicitud_historial';

    protected $fillable = [
        'solicitud_id',
        'usuario_id',
        'actor_tipo',
        'estado_anterior',
        'estado_nuevo',
        'comentario',
        'metadata',
        'ip',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('solicitud_historial es inmutable: no se permiten actualizaciones.');
        });

        static::deleting(function (): never {
            throw new LogicException('solicitud_historial es inmutable: no se permiten eliminaciones.');
        });
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class, 'solicitud_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
