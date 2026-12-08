@extends('reportes.pdf.layout')

@section('contenido')
    @if(!empty($datos['resumen']))
        <table>
            <tr class="kpi-row">
                <td><div class="kpi-val">{{ $datos['resumen']['recibidas'] }}</div><div class="kpi-lbl">Recibidas</div></td>
                <td><div class="kpi-val">{{ $datos['resumen']['resueltas'] }}</div><div class="kpi-lbl">Resueltas</div></td>
                <td><div class="kpi-val">{{ $datos['resumen']['tiempo_promedio_h'] }} h</div><div class="kpi-lbl">Tiempo prom.</div></td>
                <td><div class="kpi-val">{{ $datos['resumen']['pct_en_plazo'] }} %</div><div class="kpi-lbl">En plazo (SLA)</div></td>
                <td><div class="kpi-val">{{ $datos['resumen']['pct_aprob_auto'] }} %</div><div class="kpi-lbl">Aprob. automática</div></td>
            </tr>
        </table>
    @endif

    <div class="section-title">Desglose por {{ $datos['agrupacion'] ?? 'periodo' }}</div>
    <table>
        <thead>
            <tr>
                <th>Periodo</th>
                <th class="num">Recibidas</th>
                <th class="num">Resueltas</th>
                <th class="num">Tiempo Prom. (h)</th>
                <th class="num">% En Plazo</th>
                <th class="num">% Automáticas</th>
                <th class="num">Abandono (%)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($datos['filas'] as $fila)
                <tr>
                    <td>{{ $fila['periodo'] }}</td>
                    <td class="num">{{ $fila['recibidas'] }}</td>
                    <td class="num">{{ $fila['resueltas'] }}</td>
                    <td class="num">{{ $fila['tiempo_promedio_h'] }}</td>
                    <td class="num">{{ $fila['pct_en_plazo'] }} %</td>
                    <td class="num">{{ $fila['pct_aprob_auto'] }} %</td>
                    <td class="num">{{ $fila['tasa_abandono'] }} %</td>
                </tr>
            @empty
                <tr><td colspan="7">Sin registros en el periodo seleccionado.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
