@extends('layouts.app')

@section('title', 'Facturas')
@section('page-title', 'Facturas')

@section('content')
    @if (session('success'))
        <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif

    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Facturas</h1>
            <p class="mt-1 text-sm text-slate-500">Consulta las facturas registradas.</p>
        </div>
        <x-button href="{{ route('detallefacturas.create') }}">Nueva factura</x-button>
    </div>

    <x-list-filters :action="route('facturas.index')" :filters="$filtros" :has-filters="$hayFiltros" :result-count="$facturas->total()" search-placeholder="Buscar facturas..." class="list-filter-facturas">
        <select name="buscar_por" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            @foreach (['todos' => 'Todos los campos', 'id' => 'ID', 'numero' => 'Número', 'cliente' => 'Cliente', 'documento' => 'Documento'] as $value => $label)
                <option value="{{ $value }}" @selected(($filtros['buscar_por'] ?? 'todos') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="estado" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Todos los estados</option>
            @foreach (['borrador', 'emitida', 'pagada', 'anulada'] as $estado)
                <option value="{{ $estado }}" @selected(($filtros['estado'] ?? '') === $estado)>{{ ucfirst($estado) }}</option>
            @endforeach
        </select>
        <label class="list-filter-date">Desde<input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}" aria-label="Desde"></label>
        <label class="list-filter-date">Hasta<input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" aria-label="Hasta"></label>
    </x-list-filters>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table data-datatable data-ajax-url="{{ route('facturas.index') }}" class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Número</th>
                        <th class="px-5 py-3">Cliente</th>
                        <th class="px-5 py-3">Fecha</th>
                        <th class="px-5 py-3">Estado</th>
                        <th class="px-5 py-3 text-right">Total</th>
                        <th class="px-5 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white text-slate-600">
                    @foreach ($facturas as $factura)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4 font-medium text-slate-800">{{ $factura->numero }}</td>
                            <td class="px-5 py-4">{{ $factura->cliente_nombre }}</td>
                            <td class="px-5 py-4">{{ $factura->fecha->format('d/m/Y') }}</td>
                            <td class="px-5 py-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium capitalize">{{ $factura->estado }}</span></td>
                            <td class="px-5 py-4 text-right font-medium">${{ number_format($factura->total, 2, ',', '.') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('facturas.show', $factura->id_factura) }}" target="_self" class="p-1 text-slate-600 hover:text-slate-900" title="Ver factura" aria-label="Ver factura">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                    @can('eliminar facturas')
                                        <form action="{{ route('detallefacturas.destroy', $factura->id_factura) }}" method="POST" onsubmit="return confirm('¿Eliminar esta factura? Esta acción no se puede deshacer.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1 text-red-600 hover:text-red-800" title="Eliminar factura" aria-label="Eliminar factura">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a1.995 1.995 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
@endsection
