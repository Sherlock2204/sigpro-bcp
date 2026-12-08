@extends('reportes.pdf.layout')

@section('nota_adicional')
    {{ $datos['leyenda'] }}
@endsection

@section('contenido')
    <table>
        <tr class="kpi-row">
            <td><div class="kpi-val">{{ $datos['resumen']['total_solicitudes'] }}</div><div class="kpi-lbl">Solicitudes</div></td>
            <td><div class="kpi-val">{{ $datos['resumen']['total_aprobadas'] }}</div><div class="kpi-lbl">Aprobadas</div></td>
            <td><div class="kpi-val">S/ {{ number_format($datos['resumen']['monto_aprobado'], 2) }}</div><div class="kpi-lbl">Monto Aprobado</div></td>
            <td><div class="kpi-val">S/ {{ number_format($datos['resumen']['monto_desembolsado'], 2) }}</div><div class="kpi-lbl">Monto Desembolsado</div></td>
            <td><div class="kpi-val">{{ $datos['resumen']['pct_en_plazo'] }} %</div><div class="kpi-lbl">Cumplimiento SLA</div></td>
        </tr>
    </table>

    <div class="section-title">1. Operaciones por Producto y Canal</div>
    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Canal</th>
                <th class="num">Total</th>
                <th class="num">Aprobadas</th>
                <th class="num">Monto Aprobado (S/)</th>
                <th class="num">Desembolsadas</th>
                <th class="num">Monto Desembolsado (S/)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($datos['por_producto_canal'] as $f)
                <tr>
                    <td>{{ $f['producto'] }}</td>
                    <td>{{ $f['canal'] }}</td>
                    <td class="num">{{ $f['total'] }}</td>
                    <td class="num">{{ $f['aprobadas'] }}</td>
                    <td class="num">{{ number_format($f['monto_aprobado'], 2) }}</td>
                    <td class="num">{{ $f['desembolsadas'] }}</td>
                    <td class="num">{{ number_format($f['monto_desembolsado'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Sin operaciones en el periodo.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">2. Rechazos por Motivo Tipificado</div>
    <table>
        <thead>
            <tr>
                <th>Motivo</th>
                <th class="num">Cantidad</th>
                <th class="num">Monto Rechazado (S/)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($datos['rechazos_por_motivo'] as $r)
                <tr>
                    <td>{{ $r['motivo'] }}</td>
                    <td class="num">{{ $r['cantidad'] }}</td>
                    <td class="num">{{ number_format($r['monto_rechazado'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Sin rechazos en el periodo.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">3. Muestra de Trazabilidad Auditable (últimas 25 decisiones)</div>
    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Documento</th>
                <th>Producto</th>
                <th>Canal</th>
                <th class="num">Monto (S/)</th>
                <th>Estado</th>
                <th>Origen</th>
                <th>Plazo</th>
                <th>Decisión</th>
                <th>UUID Traza</th>
            </tr>
        </thead>
        <tbody>
            @forelse($datos['trazabilidad'] as $t)
                <tr>
                    <td>{{ $t['codigo'] }}</td>
                    <td>{{ $t['documento'] }}</td>
                    <td>{{ $t['producto'] }}</td>
                    <td>{{ $t['canal'] }}</td>
                    <td class="num">{{ number_format($t['monto'], 2) }}</td>
                    <td>{{ $t['estado'] }}</td>
                    <td>{{ $t['origen'] }}</td>
                    <td>{{ $t['en_plazo'] }}</td>
                    <td>{{ $t['fecha_decision'] }}</td>
                    <td>{{ $t['uuid_traza'] }}</td>
                </tr>
            @empty
                <tr><td colspan="10">Sin registros de trazabilidad.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection

@section('pie_pagina')
    <strong>{{ $datos['leyenda'] }}</strong>
@endsection
