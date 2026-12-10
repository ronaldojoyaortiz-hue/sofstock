<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Factura {{ $factura->numero ?? $factura->id_factura }}</title>
    <style>
        @page { margin: 16mm; }
        body { color: #1f2937; font-family: DejaVu Sans, sans-serif; font-size: 10pt; }
        h1 { color: #1e3a8a; font-size: 20pt; margin: 0; }
        .muted { color: #64748b; }
        .header, .details, .totals { width: 100%; }
        .header td { padding: 4px 0; vertical-align: top; }
        .details { border-collapse: collapse; margin-top: 24px; }
        .details th, .details td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        .details th { background: #eff6ff; color: #1e3a8a; font-size: 9pt; }
        .number { text-align: right !important; }
        .totals { margin-top: 18px; }
        .totals td { padding: 5px 0; text-align: right; }
        .grand-total { border-top: 1px solid #94a3b8; color: #111827; font-size: 12pt; font-weight: bold; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <h1>Factura</h1>
                <div class="muted">N.º {{ $factura->numero ?? $factura->id_factura }}</div>
            </td>
            <td class="number">
                <strong>Fecha:</strong> {{ $factura->fecha->format('d/m/Y') }}<br>
                <strong>Hora:</strong> {{ $factura->created_at?->format('H:i') ?? '—' }}
            </td>
        </tr>
        <tr>
            <td>
                <strong>Cliente:</strong> {{ $factura->cliente_nombre }}<br>
                <strong>Documento:</strong> {{ $factura->cliente_documento ?? '—' }}
            </td>
        </tr>
    </table>

    <table class="details">
        <thead>
            <tr>
                <th>Producto</th>
                <th class="number">Cantidad</th>
                <th class="number">Precio unitario</th>
                <th class="number">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($factura->detalles as $detalle)
                <tr>
                    <td>{{ $detalle->producto_nombre ?? ($detalle->producto?->nombre ?? 'Producto') }}</td>
                    <td class="number">{{ number_format($detalle->cantidad, 0, ',', '.') }}</td>
                    <td class="number">${{ number_format($detalle->precio_unitario, 2, ',', '.') }}</td>
                    <td class="number">${{ number_format((float) $detalle->cantidad * (float) $detalle->precio_unitario, 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="muted">No hay productos en esta factura.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal: ${{ number_format($factura->subtotal ?? 0, 2, ',', '.') }}</td></tr>
        <tr><td>Impuesto: ${{ number_format($factura->impuesto ?? 0, 2, ',', '.') }}</td></tr>
        <tr class="grand-total"><td>Total: ${{ number_format($factura->total ?? 0, 2, ',', '.') }}</td></tr>
    </table>

</body>
</html>
