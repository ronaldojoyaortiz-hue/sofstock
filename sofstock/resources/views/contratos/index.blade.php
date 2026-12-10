@extends('layouts.app')

@section('title', 'Contratos del inmueble')
@section('page-title', 'Contratos')

@section('content')
    @php
        $usuarioActual = auth()->user();
        $puedeEliminarContratos = $usuarioActual?->esAdministrador()
            || (
                $usuarioActual?->can('acceder contratos')
                && $usuarioActual?->can('eliminar contratos')
            );
        $puedeCrearContratos = $usuarioActual?->esAdministrador()
            || (
                $usuarioActual?->can('acceder contratos')
                && $usuarioActual?->can('crear contratos')
            );
    @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm text-slate-500">Inmueble: {{ $inmobiliario->codigo }}</p>
            <h1 class="text-2xl font-bold text-slate-800">Contratos del inmueble {{ $inmobiliario->codigo }}</h1>
        </div>
        @if ($puedeCrearContratos)
            <div class="flex gap-3">
                <x-button href="{{ route('inmuebles.contratos.create', $inmobiliario->id_inmueble) }}">Nuevo contrato</x-button>
            </div>
        @endif
    </div>

    <x-list-filters :action="route('inmuebles.contratos.index', $inmobiliario->id_inmueble)" :filters="$filtros" :has-filters="$hayFiltros" :result-count="$contratos->total()" search-placeholder="Buscar contratos...">
        <select name="buscar_por" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            @foreach (['todos' => 'Todos los campos', 'id' => 'ID', 'numero' => 'Número', 'contraparte' => 'Contraparte', 'documento' => 'Documento', 'cargo' => 'Cargo'] as $value => $label)
                <option value="{{ $value }}" @selected(($filtros['buscar_por'] ?? 'todos') === $value)>{{ $label }}</option>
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
            <table data-datatable data-ajax-url="{{ route('inmuebles.contratos.index', $inmobiliario->id_inmueble) }}"
                class="min-w-full divide-y divide-slate-100 text-sm"





            >
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">ID</th>
                        <th class="px-5 py-3.5 font-semibold">Número</th>
                        <th class="px-5 py-3.5 font-semibold">Tipo</th>
                        <th class="px-5 py-3.5 font-semibold">Nombre de la contraparte</th>
                        <th class="px-5 py-3.5 font-semibold">Cargo</th>
                        <th class="px-5 py-3.5 font-semibold">Vigencia</th>
                        <th class="px-5 py-3.5 font-semibold">Estado</th>
                        <th class="px-5 py-3.5 text-right font-semibold">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-600">
                    @forelse ($contratos as $contrato)
                        <tr>
                            <td class="px-5 py-4 text-slate-500">{{ $contrato->id_contrato }}</td>
                            <td class="px-5 py-4 font-medium text-slate-800">{{ $contrato->numero_contrato }}</td>
                            <td class="px-5 py-4">{{ $contrato->tipo_contrato }}</td>
                            <td class="px-5 py-4">{{ $contrato->nombre_contraparte }}</td>
                            <td class="px-5 py-4">{{ $contrato->cargo_contraparte ?: 'No especificado' }}</td>
                            <td class="px-5 py-4">{{ $contrato->fecha_inicio->format('d/m/Y') }} – {{ $contrato->fecha_fin?->format('d/m/Y') ?? 'Abierto' }}</td>
                            <td class="px-5 py-4"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">{{ $contrato->estado }}</span></td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end items-center gap-2">
                                    <a class="rounded-md bg-slate-100 p-2 text-slate-700 hover:bg-slate-200 hover:text-slate-900" title="Ver detalle del contrato" aria-label="Ver detalle del contrato" href="{{ route('inmuebles.contratos.show', [$inmobiliario->id_inmueble, $contrato->id_contrato]) }}">
                                        <span class="block h-5 w-5" aria-hidden="true">@include('layouts.partials.icons', ['icon' => 'eye'])</span>
                                    </a>
                                    @if ($puedeEliminarContratos)
                                        <form action="{{ route('inmuebles.contratos.destroy', [$inmobiliario->id_inmueble, $contrato->id_contrato]) }}" method="POST" onsubmit="return confirm('¿Deseas eliminar este contrato?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="rounded-md p-2 text-red-600 hover:bg-red-50 hover:text-red-800" type="submit" title="Eliminar contrato" aria-label="Eliminar contrato">
                                                <span class="block h-5 w-5" aria-hidden="true">@include('layouts.partials.icons', ['icon' => 'trash'])</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
@endsection
