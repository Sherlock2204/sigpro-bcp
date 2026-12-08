<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class DesempenoAnalistaExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function __construct(private readonly array $datos) {}

    public function title(): string
    {
        return 'Desempeño Analista';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Analista',
            'Decisiones Manuales',
            'Aprobadas',
            'Observadas',
            'Rechazadas',
            'Tiempo Promedio (h)',
            '% En Plazo',
            'Productividad (dec./día)',
        ];
    }

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        return array_map(fn (array $f): array => [
            $f['analista'],
            $f['decisiones'],
            $f['aprobadas'],
            $f['observadas'],
            $f['rechazadas'],
            $f['tiempo_promedio_h'],
            $f['pct_en_plazo'],
            $f['productividad_dia'],
        ], $this->datos['filas'] ?? []);
    }
}
