<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CodigoSolicitudService
{
    public function generar(?int $anio = null): string
    {
        $anio ??= (int) now()->year;

        DB::table('secuencias_solicitud')->insertOrIgnore([
            'anio' => $anio,
            'ultimo_numero' => 0,
        ]);

        $fila = DB::table('secuencias_solicitud')
            ->where('anio', $anio)
            ->lockForUpdate()
            ->first();

        $siguiente = ((int) ($fila->ultimo_numero ?? 0)) + 1;

        DB::table('secuencias_solicitud')
            ->where('anio', $anio)
            ->update(['ultimo_numero' => $siguiente]);

        return sprintf('SOL-%d-%04d', $anio, $siguiente);
    }
}
