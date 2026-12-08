@extends('reportes.pdf.layout')

@section('contenido')
    <div class="section-title">Desempeño comparativo por canal omnicanal</div>
    <table>
        <thead>
            <tr>
                <th>Canal</th>
                <th class="num">Recibidas</th>
                <th class="num">Resueltas</th>
                <th class="num">Monto Total (S/)</th>
                <th class="num">Tiempo Prom. (h)</th>
                <th class="num">% Aprobación</th>
                <th class="num">% Automáticas</th>
                <th class="num">Abandono (%)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($datos['filas'] as $fila)
                <tr>
                    <td>{{ $fila['canal'] }}</td>
                    <td class="num">{{ $fila['recibidas'] }}</td>
                    <td class="num">{{ $fila['resueltas'] }}</td>
                    <td class="num">{{ number_format($fila['monto_total'], 2) }}</td>
                    <td class="num">{{ $fila['tiempo_promedio_h'] }}</td>
                    <td class="num">{{ $fila['pct_aprobacion'] }} %</td>
                    <td class="num">{{ $fila['pct_aprob_auto'] }} %</td>
                    <td class="num">{{ $fila['tasa_abandono'] }} %</td>
                </tr>
            @empty
                <tr><td colspan="8">Sin solicitudes registradas en el periodo.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
