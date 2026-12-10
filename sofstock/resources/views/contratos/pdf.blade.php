@php
    $nombreArchivo = 'Contrato-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $contrato->numero_contrato) . '.pdf';
@endphp
@extends('layouts.app')

@section('title', 'Detalle del contrato')
@section('page-title', 'Detalle del contrato')

@push('styles')
    <style>
        * { box-sizing: border-box; }
        .pdf-actions { display: flex; justify-content: flex-end; align-items: center; gap: 12px; max-width: 210mm; margin: 0 auto 18px; }
        .pdf-download { border: 0; border-radius: 6px; background: #166534; color: #fff; cursor: pointer; font-size: 14px; font-weight: 600; padding: 10px 18px; }
        .paper { width: 186mm; min-height: 273mm; margin: 0 auto 24px; padding: 16mm 15mm; background: #fff; color: #111827; font-family: "Times New Roman", Times, serif; font-size: 12pt; line-height: 1.5; }
        .header { border-bottom: 2px solid #1d4ed8; margin-bottom: 22px; padding-bottom: 14px; text-align: right; }
        .header h1 { margin: 0; color: #1e3a8a; font-size: 18pt; }
        .header p { margin: 3px 0 0; color: #64748b; }
        .metadata { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 20px; margin: 18px 0 22px; }
        .field strong { display: block; color: #475569; font-size: 9pt; text-transform: uppercase; }
        h2 { margin: 20px 0 8px; border-bottom: 1px solid #cbd5e1; padding-bottom: 5px; color: #1e3a8a; font-size: 12pt; page-break-after: avoid; }
        .text-block { white-space: pre-wrap; overflow-wrap: anywhere; }
        .signatures { display: grid; grid-template-columns: 1fr 1fr; gap: 34px; margin-top: 48px; }
        .signature { min-height: 92px; padding-top: 42px; text-align: center; page-break-inside: avoid; }
        .signature-line { border-top: 1px solid #475569; padding-top: 7px; }
        .signature p { margin: 0; }
        @page { size: A4 portrait; margin: 12mm; }
        @media print {
            body * { visibility: hidden; }
            .sofstock-pdf-document, .sofstock-pdf-document * { visibility: visible; }
            .sofstock-pdf-document { position: absolute; left: 0; top: 0; width: 100%; min-height: 0; margin: 0; padding: 0; }
            .pdf-actions { display: none !important; }
        }
        @media screen and (max-width: 760px) {
            .pdf-actions { max-width: none; align-items: flex-start; }
            .paper { width: 100%; min-height: 0; padding: 24px; }
            .metadata, .signatures { grid-template-columns: 1fr; }
        }
    </style>
@endpush

@section('content')
    <div class="pdf-actions">
        <x-button variant="secondary" href="{{ route('inmuebles.contratos.index', $inmobiliario->id_inmueble) }}">Volver</x-button>
        <button type="button" class="pdf-download" onclick="descargarContratoPdf()">Descargar</button>
    </div>
    <div id="contrato-pdf-content" class="paper sofstock-pdf-document">
        <header class="header">
            <h1>CONTRATO {{ $contrato->numero_contrato }}</h1>
            <p>{{ $contrato->tipo_contrato }}</p>
        </header>
        <section class="metadata">
            <div class="field"><strong>Inmueble</strong>{{ $inmobiliario->codigo }} · {{ $inmobiliario->direccion }}, {{ $inmobiliario->ciudad }}</div>
            <div class="field"><strong>Estado</strong>{{ $contrato->estado }}</div>
            <div class="field"><strong>Contraparte</strong>{{ $contrato->nombre_contraparte }}</div>
            <div class="field"><strong>Cargo</strong>{{ $contrato->cargo_contraparte ?: 'No especificado' }}</div>
            <div class="field"><strong>Documento</strong>{{ $contrato->tipo_documento_contraparte ?: '' }} {{ $contrato->documento_contraparte ?: 'No especificado' }}</div>
            <div class="field"><strong>Vigencia</strong>{{ $contrato->fecha_inicio->format('d/m/Y') }} – {{ $contrato->fecha_fin?->format('d/m/Y') ?? 'Abierta' }}</div>
            <div class="field"><strong>Valor</strong>{{ $contrato->valor !== null ? '$'.number_format((float) $contrato->valor, 2, ',', '.') : 'No especificado' }}</div>
            <div class="field"><strong>Lugar de firma</strong>{{ $contrato->lugar_firma ?: 'No especificado' }}</div>
        </section>
        <section><h2>Objeto del contrato</h2><div class="text-block">{{ $contrato->objeto ?: 'Sin información.' }}</div></section>
        <section><h2>Obligaciones de las partes</h2><div class="text-block">{{ $contrato->obligaciones ?: 'Sin información.' }}</div></section>
        <section><h2>Cláusulas adicionales</h2><div class="text-block">{{ $contrato->clausulas ?: 'Sin información.' }}</div></section>
        <section><h2>Observaciones</h2><div class="text-block">{{ $contrato->observaciones ?: 'Sin observaciones.' }}</div></section>
        <section>
            <h2>Firmas</h2>
            <div class="signatures">
                @foreach($contrato->firmantesParaMostrar() as $firmante)
                    <div class="signature"><div class="signature-line"><p>{{ $firmante['nombre'] ?? '' }}</p><p>{{ $firmante['cargo'] ?? $firmante['rol'] ?? '' }}</p><p>Firma</p></div></div>
                @endforeach
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" referrerpolicy="no-referrer"></script>
    <script>
        function descargarContratoPdf() {
            const documento = document.getElementById('contrato-pdf-content');
            if (!window.html2pdf || !documento) {
                window.print();
                return;
            }
            html2pdf().set({
                margin: [12,12,12,12],
                filename: @json($nombreArchivo),
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                pagebreak: { mode: ['css', 'legacy'], avoid: ['.signature'] }
            }).from(documento).save().catch((error) => {
                console.error('Error al generar el PDF del contrato:', error);
                alert('No se pudo generar el PDF. Intenta nuevamente o usa la opción de impresión.');
            });
        }
    </script>
@endpush
