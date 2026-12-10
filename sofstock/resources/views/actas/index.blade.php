 @extends('layouts.app')

@section('title', 'Actas')
@section('page-title', 'Gestión de actas')

@section('content')
@php
    $usuario = auth()->user();
    $esAdministrador = $usuario->hasRole('administrador')
        || mb_strtolower(trim($usuario->rol?->nombre_rol ?? '')) === 'administrador';
    $accionesTabla = [['label' => 'Ver', 'url' => route('actas.show', '__id__')]];
    if ($usuario->can('eliminar actas')) {
        $accionesTabla[] = ['label' => 'Eliminar', 'url' => route('actas.destroy', '__id__'), 'method' => 'DELETE', 'confirm' => '¿Deseas eliminar esta acta?'];
    }
@endphp

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-gray-800">Actas registradas</h2>
            <p class="text-sm text-gray-500">Consulta y administra las actas de la cooperativa.</p>
        </div>

        @if ($esAdministrador || $usuario->can('crear actas'))
            <a href="{{ route('actas.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2 text-white hover:bg-blue-800">
                Crear acta
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="rounded-lg bg-green-100 p-3 text-green-800">
            {{ session('success') }}
        </div>
    @endif

<x-list-filters :action="route('actas.index')" :filters="$filtros" :has-filters="$hayFiltros" :result-count="$actas->total()" search-placeholder="Buscar actas...">
    <select name="buscar_por" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        @foreach (['todos' => 'Todos los campos', 'id' => 'ID', 'codigo' => 'Código', 'titulo' => 'Título', 'lugar' => 'Lugar', 'responsable' => 'Responsable'] as $value => $label)
            <option value="{{ $value }}" @selected(($filtros['buscar_por'] ?? 'todos') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <select name="tipo" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <option value="">Todos los tipos</option>
        @foreach ($tiposActa as $tipo)
            <option value="{{ $tipo }}" @selected(($filtros['tipo'] ?? '') === $tipo)>{{ ucfirst(str_replace('_', ' ', $tipo)) }}</option>
        @endforeach
    </select>
    <select name="estado" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <option value="">Todos los estados</option>
        @foreach (['borrador', 'pendiente_aprobacion', 'aprobada', 'firmada', 'anulada'] as $estado)
            <option value="{{ $estado }}" @selected(($filtros['estado'] ?? '') === $estado)>{{ ucfirst(str_replace('_', ' ', $estado)) }}</option>
        @endforeach
    </select>
    <label class="list-filter-date">Desde<input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}" aria-label="Desde"></label>
    <label class="list-filter-date">Hasta<input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" aria-label="Hasta"></label>
</x-list-filters>

<div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table data-datatable data-ajax-url="{{ route('actas.index') }}"
            class="min-w-full divide-y divide-gray-200"





        >
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-sm font-semibold">Código</th>
                    <th class="px-4 py-3 text-left text-sm font-semibold">Tipo de acta</th>
                    <th class="px-4 py-3 text-left text-sm font-semibold">Fecha</th>
                    <th class="px-4 py-3 text-left text-sm font-semibold">Estado</th>
                    <th class="px-4 py-3 text-center text-sm font-semibold">Acciones</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
                @forelse($actas as $acta)
                    <tr>
                        <td class="px-4 py-3 text-sm">{{ $acta->codigo }}</td>
                        <td class="px-4 py-3 text-sm">
                            {{ [
                                'entrega' => 'Acta de entrega',
                                'recibo' => 'Acta de recibo',
                                'junta_directiva' => 'Junta directiva',
                                'asamblea' => 'Asamblea',
                                'inventario' => 'Acta de inventario',
                                'devolucion' => 'Acta de devolución',
                            ][$acta->tipo_acta] ?? $acta->tipo_acta }}
                        </td>
                        <td class="px-4 py-3 text-sm">
                            {{ $acta->fecha?->format('d/m/Y') }}
                        </td>
                        <td class="px-4 py-3 text-sm">
                            {{ ucfirst(str_replace('_', ' ', $acta->estado)) }}
                        </td>
                        <td class="px-4 py-3 text-center text-sm">
                            <div class="flex items-center justify-center gap-3">
                                <a href="{{ route('actas.show', $acta->id) }}" class="text-sky-700 transition hover:text-sky-900" title="Ver acta" aria-label="Ver acta">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z" /><circle cx="12" cy="12" r="3" /></svg>
                                </a>

                                @can('eliminar actas')
                                    <form action="{{ route('actas.destroy', $acta->id) }}"
                                          method="POST"
                                          onsubmit="return confirm('¿Deseas eliminar esta acta?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 transition hover:text-red-800" title="Eliminar acta" aria-label="Eliminar acta">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M3 6h18" /><path d="M8 6V4h8v2" /><path d="m19 6-1 14H6L5 6" /><path d="M10 11v5M14 11v5" /></svg>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                @endforelse
            </tbody>
        </table>
    </div>


</div>
@endsection
