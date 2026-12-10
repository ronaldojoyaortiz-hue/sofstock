<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Producto #{{ $producto->id }} - {{ $producto->nombre }}</title>
    <style>
        @page { margin: 18mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1e293b; font-size: 12px; }
        .header { border-bottom: 3px solid #2563eb; padding-bottom: 12px; margin-bottom: 20px; }
        h1 { margin: 0; font-size: 22px; }
        .meta { color: #64748b; margin-top: 5px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { border: 1px solid #cbd5e1; padding: 10px; vertical-align: top; }
        td.label { width: 28%; background: #f1f5f9; color: #475569; font-weight: bold; }
        th { background: #f1f5f9; color: #475569; text-align: left; }
        .status { display: inline-block; padding: 4px 8px; border-radius: 12px; background: #dcfce7; color: #166534; }
        .actions { position: fixed; top: 16px; right: 18px; z-index: 50; display: flex; gap: 10px; }
        button, .back-button { border: 0; border-radius: 6px; background: #2563eb; color: white; padding: 8px 14px; cursor: pointer; font-weight: 600; text-decoration: none; }
        .back-button { background: #64748b; }
        #producto-pdf-content { margin-top: 38px; }
        @media print {
            .actions { display: none; }
            @page { margin: 15mm; }
            #producto-pdf-content { margin-top: 0; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="descargarProductoPdf()">Descargar PDF</button>
        <a class="back-button" href="{{ route('productos.index') }}">Volver</a>
    </div>
    <main id="producto-pdf-content">
        <div class="header">
            <h1>{{ $producto->nombre }}</h1>
            <div class="meta">Producto #{{ $producto->id }} · Generado el {{ now()->format('d/m/Y H:i') }}</div>
        </div>
        <table>
            <tr><td class="label">Estado</td><td>{{ $producto->estado }}</td></tr>
            <tr><td class="label">Activo</td><td>{{ $producto->activo ? 'Sí' : 'No' }}</td></tr>
            <tr><td class="label">Nombre</td><td>{{ $producto->nombre }}</td></tr>
            <tr><td class="label">Marca</td><td>{{ $producto->marca ?: 'No registrada' }}</td></tr>
            <tr><td class="label">Descripción</td><td>{{ $producto->descripcion ?: 'No registrada' }}</td></tr>
            <tr><td class="label">Categoría</td><td>{{ $producto->categoria?->nombre ?? 'Sin categoría' }}</td></tr>
            <tr><td class="label">Proveedor</td><td>{{ $producto->proveedor?->razon_social ?? 'Sin proveedor' }}</td></tr>
            <tr><td class="label">Precio de compra</td><td>${{ number_format((float) $producto->precio_compra, 2, ',', '.') }}</td></tr>
            <tr><td class="label">Precio de venta</td><td>${{ number_format((float) $producto->precio_base, 2, ',', '.') }}</td></tr>
            <tr><td class="label">Cantidad comprada</td><td>{{ number_format((float) ($producto->cantidad_comprada ?? 0), 2, ',', '.') }}</td></tr>
            <tr><td class="label">Cantidad disponible</td><td>{{ number_format((float) $producto->stock_actual, 2, ',', '.') }}</td></tr>
            <tr><td class="label">Cantidad dañada</td><td>{{ number_format((float) ($producto->cantidad_danada ?? 0), 2, ',', '.') }}</td></tr>
            <tr><td class="label">Caducidad más próxima</td><td>{{ $producto->fecha_caducidad?->format('d/m/Y') ?? 'No registrada' }}</td></tr>
        </table>

        <h2>Historial de compras y lotes</h2>
        @if ($producto->lotes->isEmpty())
            <p>No hay lotes registrados para este producto.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Fecha de compra</th>
                        <th>Cantidad comprada</th>
                        <th>Cantidad disponible</th>
                        <th>Cantidad dañada</th>
                        <th>Caducidad</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($producto->lotes as $lote)
                        <tr>
                            <td>{{ $lote->tipo === 'compra' ? 'Compra' : 'Saldo inicial' }}</td>
                            <td>{{ $lote->fecha_compra?->format('d/m/Y') }}</td>
                            <td>{{ $lote->tipo === 'compra' ? number_format((float) $lote->cantidad_ingresada, 2, ',', '.') : '—' }}</td>
                            <td>{{ number_format((float) $lote->cantidad_disponible, 2, ',', '.') }}</td>
                            <td>{{ number_format((float) ($lote->cantidad_danada ?? 0), 2, ',', '.') }}</td>
                            <td>{{ $lote->fecha_caducidad?->format('d/m/Y') ?? 'No registrada' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </main>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" referrerpolicy="no-referrer"></script>
    <script>
        function descargarProductoPdf() {
            const documento = document.getElementById('producto-pdf-content');
            if (!window.html2pdf || !documento) {
                alert('No se pudo cargar el generador de PDF. Intenta nuevamente.');
                return;
            }

            html2pdf().set({
                margin: [12, 12, 12, 12],
                filename: @json('Producto-' . $producto->id . '-' . \Illuminate\Support\Str::slug($producto->nombre) . '.pdf'),
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            }).from(documento).save();
        }
    </script>
</body>
</html>
