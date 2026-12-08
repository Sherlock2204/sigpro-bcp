<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class DesempenoPeriodoExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function __construct(private readonly array $datos) {}

    public function title(): string
    {
        return 'Desempeño Periodo';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Periodo',
            'Recibidas',
            'Resueltas',
            'Tiempo Promedio (h)',
            '% En Plazo (SLA)',
            '% Aprob. Automática',
            'Tasa Abandono (%)',
        ];
    }

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        return array_map(fn (array $f): array => [
            $f['periodo'],
            $f['recibidas'],
            $f['resueltas'],
            $f['tiempo_promedio_h'],
            $f['pct_en_plazo'],
            $f['pct_aprob_auto'],
            $f['tasa_abandono'],
        ], $this->datos['filas'] ?? []);
    }
}
