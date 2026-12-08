<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class DesempenoCanalExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function __construct(private readonly array $datos) {}

    public function title(): string
    {
        return 'Desempeño Canal';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Canal',
            'Recibidas',
            'Resueltas',
            'Monto Total (S/)',
            'Tiempo Promedio (h)',
            '% Aprobación',
            '% Aprob. Automática',
            '% En Plazo',
            'Tasa Abandono (%)',
        ];
    }

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        return array_map(fn (array $f): array => [
            $f['canal'],
            $f['recibidas'],
            $f['resueltas'],
            $f['monto_total'],
            $f['tiempo_promedio_h'],
            $f['pct_aprobacion'],
            $f['pct_aprob_auto'],
            $f['pct_en_plazo'],
            $f['tasa_abandono'],
        ], $this->datos['filas'] ?? []);
    }
}
