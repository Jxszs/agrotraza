<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de trazabilidad - AgroTraza</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #1f2937; margin: 32px; }
        h1 { font-size: 20px; margin: 0 0 4px; color: #14532d; }
        h2 { font-size: 13px; margin: 18px 0 8px; }
        .subtitle { color: #6b7280; margin-bottom: 18px; }
        .meta { display: flex; gap: 32px; margin-bottom: 16px; padding: 10px 12px; background: #f3f4f6; border-radius: 6px; }
        .meta strong { display: block; color: #374151; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #14532d; color: white; font-size: 10px; text-transform: uppercase; }
        tr:nth-child(even) td { background: #f9fafb; }
        .no-print { margin-bottom: 16px; }
        button { background: #14532d; color: white; border: 0; padding: 9px 16px; border-radius: 6px; cursor: pointer; font-size: 12px; }
        footer { margin-top: 20px; color: #6b7280; font-size: 10px; }
        @media print {
            body { margin: 12px; }
            .no-print { display: none; }
            @page { size: landscape; margin: 12mm; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">Guardar como PDF / Imprimir</button>
    </div>

    <h1>AgroTraza — Reporte de trazabilidad</h1>
    <p class="subtitle">Historial cronológico de actividades agrícolas</p>

    <div class="meta">
        <div><strong>Lote</strong>{{ $ruta }}</div>
        <div><strong>Desde</strong>{{ $fechaDesde !== '' ? $fechaDesde : 'Inicio' }}</div>
        <div><strong>Hasta</strong>{{ $fechaHasta !== '' ? $fechaHasta : 'Hoy' }}</div>
        <div><strong>Registros</strong>{{ count($actividades) }}</div>
        <div><strong>Generado por</strong>{{ $generadoPor }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Hora</th>
                <th>Tipo</th>
                <th>Ubicación</th>
                <th>Ciclo</th>
                <th>Responsable</th>
                <th>Registrado por</th>
                <th>Ejecutor</th>
                <th>Cantidad</th>
                <th>Resultado</th>
                <th>Estado</th>
                <th>Observaciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($actividades as $actividad)
                <tr>
                    <td>{{ $actividad['fecha_formato'] }}</td>
                    <td>{{ $actividad['hora'] ?? '—' }}</td>
                    <td>{{ $actividad['tipo_label'] }}</td>
                    <td>{{ $actividad['ruta_lote'] }}</td>
                    <td>{{ $actividad['ciclo_nombre'] ?? '—' }}</td>
                    <td>{{ $actividad['responsable'] }}</td>
                    <td>{{ $actividad['registrado_por'] }}</td>
                    <td>{{ $actividad['operario'] }}</td>
                    <td>
                        @if ($actividad['cantidad'] !== null)
                            {{ $actividad['cantidad'] }} {{ $actividad['unidad_simbolo'] ?? '' }}
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $actividad['resultado_label'] ?? '—' }}</td>
                    <td>{{ $actividad['estado_label'] }}</td>
                    <td>{{ $actividad['observaciones'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="12">No hay actividades para los filtros seleccionados.</td></tr>
            @endforelse
        </tbody>
    </table>

    <footer>
        Documento generado por AgroTraza el {{ now()->format('d/m/Y H:i') }}.
        Los datos mostrados corresponden al historial registrado en el sistema.
    </footer>

    <script>window.addEventListener('load', () => { /* El usuario elige Imprimir o Guardar como PDF. */ });</script>
</body>
</html>
