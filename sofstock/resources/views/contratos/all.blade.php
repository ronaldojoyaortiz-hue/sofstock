@extends('layouts.app')

@section('title', 'Contratos')
@section('page-title', 'Contratos')

@section('content')
    <div class="mb-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Contratos</h1>
                <p class="mt-1 text-sm text-slate-500">Consulta los contratos registrados y sus inmuebles.</p>
            </div>
            <x-button href="{{ route('contratos.create') }}">Registrar contrato</x-button>
        </div>
    </div>

    <x-list-filters :action="route('contratos.index')" :filters="$filtros" :has-filters="$hayFiltros" :result-count="$contratos->total()" search-placeholder="Buscar contratos...">
        <select name="buscar_por" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            @foreach (['todos' => 'Todos los campos', 'id' => 'ID', 'numero' => 'Número', 'contraparte' => 'Contraparte', 'documento' => 'Documento', 'inmueble_codigo' => 'Código del inmueble', 'direccion' => 'Dirección', 'ciudad' => 'Ciudad'] as $value => $label)
                <option value="{{ $value }}" @selected(($filtros['buscar_por'] ?? 'todos') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="inmueble" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Todos los inmuebles</option>
            @foreach ($inmuebles as $inmueble)
                <option value="{{ $inmueble->id_inmueble }}" @selected(($filtros['inmueble'] ?? '') == $inmueble->id_inmueble)>{{ $inmueble->codigo }}</option>
            @endforeach
        </select>
        <select name="tipo" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Todos los tipos</option>
            @foreach (['Arrendamiento', 'Compraventa', 'Administración', 'Otro'] as $tipo)
                <option value="{{ $tipo }}" @selected(($filtros['tipo'] ?? '') === $tipo)>{{ $tipo }}</option>
            @endforeach
        </select>
        <select name="estado" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Todos los estados</option>
            @foreach (['Vigente', 'Finalizado', 'Cancelado'] as $estado)
                <option value="{{ $estado }}" @selected(($filtros['estado'] ?? '') === $estado)>{{ $estado }}</option>
            @endforeach
        </select>
        <label class="list-filter-date">Desde<input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}" aria-label="Desde"></label>
        <label class="list-filter-date">Hasta<input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" aria-label="Hasta"></label>
    </x-list-filters>

    <x-card :padding="false">
<div class="overflow-x-auto">
            <table data-datatable data-ajax-url="{{ route('contratos.index') }}"
                class="min-w-full divide-y divide-slate-100 text-sm"





            >
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Número</th>
                        <th class="px-5 py-3.5 font-semibold">ID</th>
                        <th class="px-5 py-3.5 font-semibold">Inmueble</th>
                        <th class="px-5 py-3.5 font-semibold">Tipo</th>
                        <th class="px-5 py-3.5 font-semibold">Contraparte</th>
                        <th class="px-5 py-3.5 font-semibold">Vigencia</th>
                        <th class="px-5 py-3.5 font-semibold">Estado</th>
                        <th class="px-5 py-3.5 text-right font-semibold">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-600">
                    @forelse ($contratos as $contrato)
                        <tr>
                            <td class="px-5 py-4 font-medium text-slate-800">
                                {{ $contrato->numero_contrato }}
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $contrato->id_contrato }}</td>
                            <td class="px-5 py-4">
                                <span class="block font-medium text-slate-800">{{ $contrato->inmueble_codigo }}</span>
                                <span class="text-xs text-slate-500">{{ $contrato->inmueble_direccion }}, {{ $contrato->inmueble_ciudad }}</span>
                            </td>
                            <td class="px-5 py-4">{{ $contrato->tipo_contrato }}</td>
                            <td class="px-5 py-4">{{ $contrato->nombre_contraparte }}</td>
                            <td class="px-5 py-4">
                                {{ $contrato->fecha_inicio->format('d/m/Y') }}
                                – {{ $contrato->fecha_fin?->format('d/m/Y') ?? 'Abierto' }}
                            </td>
                            <td class="px-5 py-4">
                                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                                    {{ $contrato->estado }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a
                                    class="inline-flex rounded-md bg-slate-100 p-2 text-slate-700 hover:bg-slate-200 hover:text-slate-900"
                                    href="{{ route('inmuebles.contratos.show', [$contrato->id_inmueble, $contrato->id_contrato]) }}"
                                    title="Ver detalle del contrato"
                                    aria-label="Ver detalle del contrato"
                                >
                                    <span class="block h-5 w-5" aria-hidden="true">@include('layouts.partials.icons', ['icon' => 'eye'])</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                    @endforelse
                </tbody>
            </table>
        </div>

    </x-card>
@endsection
