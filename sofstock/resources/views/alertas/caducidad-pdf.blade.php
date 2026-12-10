<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe de caducidad</title>
    <style>
        @page { margin: 12mm; }
        body { color: #1f2937; font-family: DejaVu Sans, sans-serif; font-size: 9pt; }
        h1 { color: #1e3a8a; font-size: 18pt; margin: 0 0 4px; }
        h2 { color: #1e3a8a; font-size: 12pt; margin: 20px 0 7px; }
        p { color: #64748b; margin: 0 0 14px; }
        .metadata { margin: 14px 0; color: #475569; }
        table { border-collapse: collapse; margin: 6px 0 14px; width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; vertical-align: top; }
        th { background: #eff6ff; color: #1e3a8a; font-size: 8pt; }
        tr { page-break-inside: avoid; }
        .empty { color: #64748b; font-style: italic; }
    </style>
</head>
<body>
    <h1>{{ config('app.name') }} · Informe de caducidad</h1>
    <p>Lotes vencidos y próximos a vencer en 30 días</p>

    <div class="metadata">
        Generado el {{ $generadoEn->format('d/m/Y H:i') }} ·
        Próximos a vencer hasta {{ $limite->format('d/m/Y') }} ·
        {{ $productosVencidos->count() + $productosPorVencer->count() }} lotes con cantidades disponibles
    </div>

    @foreach ([
        ['titulo' => 'Lotes vencidos', 'lotes' => $productosVencidos],
        ['titulo' => 'Lotes próximos a vencer', 'lotes' => $productosPorVencer],
    ] as $seccion)
        <section>
            <h2>{{ $seccion['titulo'] }} ({{ $seccion['lotes']->count() }})</h2>
            @if ($seccion['lotes']->isNotEmpty())
                <table>
                    <thead>
                        <tr>
                            <th>Proveedor</th>
                            <th>Categoría</th>
                            <th>Producto</th>
                            <th>Cantidad comprada</th>
                            <th>{{ $loop->first ? 'Cantidad vencida' : 'Cantidad disponible' }}</th>
                            <th>Cantidad dañada</th>
                            <th>Fecha de vencimiento</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($seccion['lotes'] as $lote)
                            <tr>
                                <td>{{ $lote->proveedor?->razon_social ?? '—' }}</td>
                                <td>{{ $lote->producto?->categoria?->nombre ?? '—' }}</td>
                                <td>{{ $lote->producto?->nombre ?? 'Producto eliminado' }}</td>
                                <td>{{ $lote->tipo === 'compra' ? number_format((float) $lote->cantidad_ingresada, 2, ',', '.') : '—' }}</td>
                                <td>{{ number_format((float) $lote->cantidad_disponible, 2, ',', '.') }} {{ $lote->producto?->unidad_base }}</td>
                                <td>{{ number_format((float) ($lote->cantidad_danada ?? 0), 2, ',', '.') }} {{ $lote->producto?->unidad_base }}</td>
                                <td>{{ $lote->fecha_caducidad?->format('d/m/Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="empty">No hay lotes con cantidades disponibles en esta sección.</p>
            @endif
        </section>
    @endforeach
</body>
</html>
