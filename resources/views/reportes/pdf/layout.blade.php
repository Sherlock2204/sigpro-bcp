<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $datos['titulo'] ?? 'Reporte SIGPRO-BCP' }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 18px; }
        .header { background: #002A8D; color: #ffffff; padding: 12px 16px; border-bottom: 4px solid #FF7800; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 16px; }
        .header .sub { font-size: 10px; color: #dbeafe; margin-top: 3px; }
        .meta { font-size: 10px; color: #475569; margin-bottom: 12px; }
        .demo-note { background: #fef3c7; border: 1px solid #f59e0b; color: #78350f; padding: 6px 10px; font-size: 9.5px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th { background: #f1f5f9; color: #0f172a; text-align: left; padding: 6px 8px; border: 1px solid #cbd5e1; font-size: 10px; }
        td { padding: 5px 8px; border: 1px solid #e2e8f0; font-size: 10px; }
        .num { text-align: right; }
        .section-title { font-size: 12px; font-weight: bold; color: #002A8D; margin: 12px 0 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        .kpi-row td { background: #f8fafc; text-align: center; padding: 8px; }
        .kpi-val { font-size: 14px; font-weight: bold; color: #002A8D; }
        .kpi-lbl { font-size: 9px; color: #64748b; }
        .footer { position: fixed; bottom: 0; left: 18px; right: 18px; font-size: 8.5px; color: #64748b; border-top: 1px solid #cbd5e1; padding-top: 5px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>SIGPRO-BCP — {{ $datos['titulo'] ?? 'Reporte' }}</h1>
        <div class="sub">Proceso MP-02: Evaluación Crediticia y Desembolso · Caso BCP (Grupo 03 — UNJFSC)</div>
    </div>

    <div class="demo-note">
        <strong>Entorno académico:</strong> Todos los datos mostrados son simulados.
        @yield('nota_adicional')
    </div>

    <div class="meta">
        <strong>Periodo consultado:</strong> {{ $datos['filtros']['desde'] ?? '' }} al {{ $datos['filtros']['hasta'] ?? '' }} |
        <strong>Generado el:</strong> {{ $generadoEn }} |
        <strong>Por:</strong> {{ $generadoPor }}
    </div>

    @yield('contenido')

    <div class="footer">
        SIGPRO-BCP · Entorno académico con datos simulados.
        @yield('pie_pagina')
    </div>
</body>
</html>
