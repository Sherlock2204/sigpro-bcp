<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class ReporteSbsExport implements WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function __construct(private readonly array $datos) {}

    /**
     * @return list<object>
     */
    public function sheets(): array
    {
        $datos = $this->datos;

        $hojaResumen = new class($datos) implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
        {
            /** @param array<string, mixed> $datos */
            public function __construct(private readonly array $datos) {}

            public function title(): string
            {
                return 'Producto y Canal (SBS)';
            }

            /** @return list<string> */
            public function headings(): array
            {
                return ['Producto', 'Canal', 'Total', 'Aprobadas', 'Monto Aprobado (S/)', 'Desembolsadas', 'Monto Desembolsado (S/)'];
            }

            /** @return list<list<mixed>> */
            public function array(): array
            {
                $rows = array_map(fn (array $f): array => [
                    $f['producto'],
                    $f['canal'],
                    $f['total'],
                    $f['aprobadas'],
                    $f['monto_aprobado'],
                    $f['desembolsadas'],
                    $f['monto_desembolsado'],
                ], $this->datos['por_producto_canal'] ?? []);

                $rows[] = [];
                $rows[] = [$this->datos['leyenda'] ?? 'Formato referencial académico; datos simulados.'];

                return $rows;
            }
        };

        $hojaRechazos = new class($datos) implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
        {
            /** @param array<string, mixed> $datos */
            public function __construct(private readonly array $datos) {}

            public function title(): string
            {
                return 'Rechazos por Motivo';
            }

            /** @return list<string> */
            public function headings(): array
            {
                return ['Motivo de Rechazo', 'Cantidad', 'Monto Rechazado (S/)'];
            }

            /** @return list<list<mixed>> */
            public function array(): array
            {
                return array_map(fn (array $f): array => [
                    $f['motivo'],
                    $f['cantidad'],
                    $f['monto_rechazado'],
                ], $this->datos['rechazos_por_motivo'] ?? []);
            }
        };

        $hojaTrazabilidad = new class($datos) implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
        {
            /** @param array<string, mixed> $datos */
            public function __construct(private readonly array $datos) {}

            public function title(): string
            {
                return 'Trazabilidad Auditable';
            }

            /** @return list<string> */
            public function headings(): array
            {
                return ['Código', 'Documento', 'Producto', 'Canal', 'Monto (S/)', 'Estado', 'Origen Decisión', 'En Plazo', 'Fecha Decisión', 'UUID Traza'];
            }

            /** @return list<list<mixed>> */
            public function array(): array
            {
                return array_map(fn (array $f): array => [
                    $f['codigo'],
                    $f['documento'],
                    $f['producto'],
                    $f['canal'],
                    $f['monto'],
                    $f['estado'],
                    $f['origen'],
                    $f['en_plazo'],
                    $f['fecha_decision'],
                    $f['uuid_traza'],
                ], $this->datos['trazabilidad'] ?? []);
            }
        };

        return [$hojaResumen, $hojaRechazos, $hojaTrazabilidad];
    }
}
