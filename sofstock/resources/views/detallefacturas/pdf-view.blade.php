@extends('layouts.app')

@section('title', 'Factura ' . ($factura->numero ?? $factura->id_factura))
@section('page-title', 'Factura')

@push('styles')
    <style>
        .invoice-pdf-frame { height: calc(100vh - 150px); min-height: 520px; }
        @media print {
            .invoice-pdf-actions { display: none !important; }
            .invoice-pdf-frame { height: 100vh; min-height: 100vh; }
            body { margin: 0; }
        }
    </style>
@endpush

@section('content')
    <div class="invoice-pdf-actions mb-4 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-semibold text-slate-800">Factura {{ $factura->numero ?? $factura->id_factura }}</h1>
            <p class="text-sm text-slate-500">{{ $factura->cliente_nombre }}</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <x-button target="_self" href="{{ route('facturas.index') }}">Volver</x-button>
            <x-button target="_self" href="{{ route('facturas.download', $factura->id_factura) }}">Descargar</x-button>
            <x-button type="button" onclick="document.getElementById('invoice-pdf').contentWindow.print()">Imprimir</x-button>
        </div>
    </div>

    <iframe
        id="invoice-pdf"
        class="invoice-pdf-frame w-full rounded-lg border border-slate-200 bg-white"
        src="{{ route('facturas.pdf', $factura->id_factura) }}#toolbar=0"
        title="PDF de la factura {{ $factura->numero ?? $factura->id_factura }}"
    ></iframe>
@endsection
