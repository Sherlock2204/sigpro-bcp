@extends('reportes.pdf.layout')

@section('contenido')
    <div class="section-title">Desempeño y productividad por analista</div>
    <table>
        <thead>
            <tr>
                <th>Analista</th>
                <th class="num">Decisiones</th>
                <th class="num">Aprobadas</th>
                <th class="num">Observadas</th>
                <th class="num">Rechazadas</th>
                <th class="num">Tiempo Prom. (h)</th>
                <th class="num">% En Plazo</th>
                <th class="num">Prod. / día</th>
            </tr>
        </thead>
        <tbody>
            @forelse($datos['filas'] as $fila)
                <tr>
                    <td>{{ $fila['analista'] }}</td>
                    <td class="num">{{ $fila['decisiones'] }}</td>
                    <td class="num">{{ $fila['aprobadas'] }}</td>
                    <td class="num">{{ $fila['observadas'] }}</td>
                    <td class="num">{{ $fila['rechazadas'] }}</td>
                    <td class="num">{{ $fila['tiempo_promedio_h'] }}</td>
                    <td class="num">{{ $fila['pct_en_plazo'] }} %</td>
                    <td class="num">{{ $fila['productividad_dia'] }}</td>
                </tr>
            @empty
                <tr><td colspan="8">Sin decisiones manuales en el periodo seleccionado.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
