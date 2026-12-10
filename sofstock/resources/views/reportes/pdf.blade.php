@php
    $datos = $reporte->datos ?? [];
    $resumen = $datos['resumen'] ?? [];
    $nombreArchivo = 'Reporte-' . $reporte->id . '-' . $reporte->fecha_desde->format('Ymd') . '-' . $reporte->fecha_hasta->format('Ymd') . '.pdf';
    $gastos = $resumen['gastos'] ?? ((float) ($resumen['inversiones'] ?? 0) + (float) ($resumen['otros_gastos'] ?? 0));
    $autorReporte = trim(($reporte->usuario?->nombre ?? '') . ' ' . ($reporte->usuario?->apellido ?? '')) ?: ($nombreSistema ?? 'SofStock');
    $tituloReporte = 'Reporte de rentabilidad';
@endphp
@extends('layouts.app')

@section('title', 'Detalle del reporte')
@section('page-title', 'Detalle del reporte')

@push('styles')
    <style>
        * { box-sizing: border-box; }
        .pdf-actions { display: flex; justify-content: flex-end; gap: 12px; margin: 0 auto 18px; max-width: 165.1mm; }
        .pdf-download { border: 0; border-radius: 6px; background: #166534; color: #fff; cursor: pointer; font-size: 14px; font-weight: 600; padding: 10px 18px; }
        .paper { width: 165.1mm; min-height: 228.6mm; margin: 0 auto 24px; padding: 0; background: #fff; color: #000; font-family: "Times New Roman", Times, serif; font-size: 12pt; line-height: 2; text-align: left; }
        .title-page { min-height: 228.6mm; display: flex; flex-direction: column; align-items: center; text-align: center; padding-top: 45mm; }
        .title-page h1, .paper-title { margin: 0 0 24pt; color: #000; font-size: 12pt; font-weight: 700; line-height: 2; text-align: center; }
        .title-page p { margin: 0 0 12pt; }
        .paper-content { page-break-before: always; break-before: page; }
        .metadata { margin: 0 0 18pt; }
        .field { margin: 0; }
        .field strong { font-weight: 700; }
        .summary { margin: 0; }
        .metric { display: flex; justify-content: space-between; gap: 16px; margin: 0; page-break-inside: avoid; }
        .metric strong, .metric span { font-size: 12pt; font-weight: 400; }
        h2 { margin: 18pt 0 0; color: #000; font-size: 12pt; font-weight: 700; line-height: 2; text-align: center; page-break-after: avoid; }
        table { width: 100%; border-collapse: collapse; margin: 0 0 4pt; border-top: 1px solid #000; border-bottom: 1px solid #000; page-break-inside: auto; }
        th, td { border: 0; padding: 3pt 5pt; text-align: left; vertical-align: top; overflow-wrap: anywhere; line-height: 1.5; }
        th { border-bottom: 1px solid #000; background: transparent; color: #000; font-size: 11pt; font-weight: 700; }
        td.numeric { text-align: right; white-space: nowrap; }
        tr { page-break-inside: avoid; }
        .table-number { margin: 12pt 0 0; font-weight: 700; line-height: 2; }
        .table-title { margin: 0 0 4pt; font-style: italic; line-height: 2; }
        .table-note, .empty { margin: 0 0 12pt; font-size: 11pt; font-style: normal; }
        .empty { font-style: italic; }
        @page { size: letter portrait; margin: 25.4mm; }
        @media print {
            body * { visibility: hidden; }
            .sofstock-pdf-document, .sofstock-pdf-document * { visibility: visible; }
            .sofstock-pdf-document { position: absolute; left: 0; top: 0; width: 165.1mm; min-height: 0; margin: 0; padding: 0; }
            .pdf-actions { display: none !important; }
        }
        @media screen and (max-width: 760px) {
            .pdf-actions { max-width: none; }
            .paper { width: 100%; min-height: 0; }
            .title-page { min-height: 75vh; }
        }
    </style>
@endpush

@section('content')
    <div class="pdf-actions">
        <x-button variant="secondary" href="{{ route('reports.index') }}">Volver</x-button>
        <button type="button" class="pdf-download" onclick="descargarReportePdf()">Descargar</button>
    </div>

    <div id="reporte-pdf-content" class="paper sofstock-pdf-document">
        <section class="title-page">
            <h1>{{ $tituloReporte }}</h1>
            <p>{{ $autorReporte }}</p>
            <p>{{ $nombreSistema ?? 'SofStock' }}</p>
            <p>{{ ucfirst($datos['etiqueta'] ?? $reporte->tipo_reporte) }}</p>
            <p>{{ $reporte->fecha_desde->format('d/m/Y') }} al {{ $reporte->fecha_hasta->format('d/m/Y') }}</p>
            <p>{{ $reporte->created_at->format('d/m/Y') }}</p>
            <p>Reporte #{{ $reporte->id }}</p>
        </section>

        <main class="paper-content">
            <h1 class="paper-title">{{ $tituloReporte }}</h1>
            <section class="metadata">
                <p class="field"><strong>Tipo de reporte:</strong> {{ ucfirst($datos['etiqueta'] ?? $reporte->tipo_reporte) }}</p>
                <p class="field"><strong>Período:</strong> {{ $reporte->fecha_desde->format('d/m/Y') }} al {{ $reporte->fecha_hasta->format('d/m/Y') }}</p>
                <p class="field"><strong>Generado por:</strong> {{ $autorReporte }}</p>
            </section>

        <section>
            <h2>Resumen financiero</h2>
            <div class="summary">
                <div class="metric"><strong>Presupuesto inicial</strong><span>{{ ($resumen['presupuesto_inicial'] ?? null) === null ? 'No registrado' : $simboloMoneda . number_format((float) $resumen['presupuesto_inicial'], 2, ',', '.') }}</span></div>
                <div class="metric"><strong>Ingresos por ventas pagadas</strong><span>{{ $simboloMoneda }}{{ number_format((float) ($resumen['ingresos'] ?? 0), 2, ',', '.') }}</span></div>
                <div class="metric"><strong>Gastos y compras a proveedores</strong><span>{{ $simboloMoneda }}{{ number_format((float) $gastos, 2, ',', '.') }}</span></div>
                <div class="metric"><strong>Pérdida por mermas</strong><span>{{ $simboloMoneda }}{{ number_format((float) ($resumen['perdida_productos'] ?? 0), 2, ',', '.') }}</span></div>
                <div class="metric"><strong>Ganancia o pérdida del período</strong><span>{{ $simboloMoneda }}{{ number_format((float) ($resumen['resultado'] ?? 0), 2, ',', '.') }}</span></div>
                @if (($resumen['presupuesto_final'] ?? null) !== null)
                    <div class="metric"><strong>Presupuesto final</strong><span>{{ $simboloMoneda }}{{ number_format((float) $resumen['presupuesto_final'], 2, ',', '.') }}</span></div>
                @endif
            </div>
        </section>

        <section>
            <h2>Ventas pagadas</h2>
            @if (($datos['facturas'] ?? []) !== [])
                <p class="table-number">Tabla 1</p>
                <p class="table-title">Facturas pagadas durante el período</p>
                <table>
                    <thead><tr><th>Factura</th><th>Cliente</th><th>Fecha</th><th>Total</th></tr></thead>
                    <tbody>
                        @foreach ($datos['facturas'] as $factura)
                            <tr>
                                <td>{{ $factura['numero'] ?? '—' }}</td>
                                <td>{{ $factura['cliente'] ?? '—' }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($factura['fecha'])->format('d/m/Y') }}</td>
                                <td class="numeric">{{ $simboloMoneda }}{{ number_format((float) ($factura['total'] ?? 0), 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="table-note">Nota. Los valores monetarios se expresan en {{ $simboloMoneda }}.</p>
            @else
                <p class="empty">No hubo ventas pagadas en este período.</p>
            @endif
        </section>

        <section>
            <h2>Gastos y compras a proveedores</h2>
            @if (($datos['movimientos'] ?? []) !== [])
                <p class="table-number">Tabla 2</p>
                <p class="table-title">Gastos y compras a proveedores durante el período</p>
                <table>
                    <thead><tr><th>Fecha</th><th>Producto</th><th>Proveedor</th><th>Detalle</th><th>Monto</th></tr></thead>
                    <tbody>
                        @foreach ($datos['movimientos'] as $movimiento)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($movimiento['fecha'])->format('d/m/Y') }}</td>
                                <td>{{ $movimiento['producto'] ?? '—' }}</td>
                                <td>{{ $movimiento['proveedor'] ?? '—' }}</td>
                                <td>{{ $movimiento['descripcion'] ?? '—' }}</td>
                                <td class="numeric">{{ $simboloMoneda }}{{ number_format((float) ($movimiento['monto'] ?? 0), 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="table-note">Nota. Los valores monetarios se expresan en {{ $simboloMoneda }}.</p>
            @else
                <p class="empty">No hay gastos ni compras a proveedores en este período.</p>
            @endif
        </section>

        <section>
            <h2>Mermas de productos</h2>
            @if (($datos['mermas'] ?? []) !== [])
                <p class="table-number">Tabla 3</p>
                <p class="table-title">Productos dañados registrados durante el período</p>
                <table>
                    <thead><tr><th>Fecha</th><th>Producto</th><th>Cantidad</th><th>Motivo</th><th>Pérdida</th></tr></thead>
                    <tbody>
                        @foreach ($datos['mermas'] as $merma)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($merma['fecha'])->format('d/m/Y') }}</td>
                                <td>{{ $merma['producto'] ?? '—' }}</td>
                                <td class="numeric">{{ number_format((float) ($merma['cantidad'] ?? 0), 0, ',', '.') }}</td>
                                <td>{{ $merma['motivo'] ?? '—' }}</td>
                                <td class="numeric">{{ $simboloMoneda }}{{ number_format((float) ($merma['valor_perdida'] ?? 0), 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="table-note">Nota. La pérdida monetaria se calcula con los valores registrados para cada merma.</p>
            @else
                <p class="empty">No hay productos dañados registrados en este período.</p>
            @endif
        </section>
        </main>
    </div>

@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" referrerpolicy="no-referrer"></script>
    <script>
        function descargarReportePdf() {
            const documento = document.getElementById('reporte-pdf-content');
            if (!window.html2pdf || !documento) {
                window.print();
                return;
            }

            html2pdf().set({
                margin: [25.4, 25.4, 25.4, 25.4],
                filename: @json($nombreArchivo),
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff', windowWidth: 850 },
                jsPDF: { unit: 'mm', format: 'letter', orientation: 'portrait' },
                pagebreak: { mode: ['css', 'legacy'], before: '.paper-content', avoid: ['tr', '.metric'] }
            }).from(documento).toPdf().get('pdf').then((pdf) => {
                const totalPages = pdf.internal.getNumberOfPages();
                for (let page = 1; page <= totalPages; page += 1) {
                    pdf.setPage(page);
                    pdf.setFont('times', 'normal');
                    pdf.setFontSize(12);
                    pdf.text(String(page), pdf.internal.pageSize.getWidth() - 25.4, 15, { align: 'right' });
                }
            }).save().catch((error) => {
                console.error('Error al generar el PDF del reporte:', error);
                alert('No se pudo generar el PDF. Intenta nuevamente o usa la opción de impresión.');
            });
        }
    </script>
@endpush
