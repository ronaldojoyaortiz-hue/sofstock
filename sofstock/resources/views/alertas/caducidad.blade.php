@extends('layouts.app')

@section('title', 'Alertas de caducidad')
@section('page-title', 'Alertas de caducidad')

@section('content')
    <div class="mb-6 flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Alertas de caducidad</h1>
            <p class="mt-1 text-sm text-slate-500">Lotes con cantidades disponibles cuya caducidad ya pasó o llega en los próximos 30 días (hasta {{ $limite->format('d/m/Y') }}).</p>
        </div>
        @can('ver alertas_caducidad')
            <x-button variant="secondary" href="{{ route('alertas.caducidad.pdf') }}">Descargar PDF</x-button>
        @endcan
    </div>

    @foreach ([
        [
            'titulo' => 'Vencidos',
            'lotes' => $productosVencidos,
            'total' => $totalVencidos,
            'cantidadLabel' => 'Cantidad vencida',
        ],
        [
            'titulo' => 'Por vencer en 30 días',
            'lotes' => $productosPorVencer,
            'total' => $totalPorVencer,
            'cantidadLabel' => 'Cantidad disponible',
        ],
    ] as $seccion)
        <section class="{{ $loop->first ? 'mb-6' : '' }} rounded-xl border {{ $loop->first ? 'border-red-200' : 'border-amber-200' }} bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-semibold {{ $loop->first ? 'text-red-800' : 'text-amber-800' }}">{{ $seccion['titulo'] }}</h2>
                <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $loop->first ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">{{ $seccion['total'] }}</span>
            </div>
            <x-list-filters
                :action="route('alertas.caducidad.index')"
                :filters="$filtros"
                :has-filters="$hayFiltros"
                :result-count="$seccion['total']"
                :search-placeholder="null"
                :filter-target="$loop->first ? 'vencidos' : 'por_vencer'"
                :compact="true"
            >
                @if ($loop->first)
                    <input type="hidden" name="buscar_por_vencer" value="{{ request('buscar_por_vencer') }}">
                    <input type="hidden" name="buscar_por_vencer_por" value="{{ request('buscar_por_vencer_por') }}">
                    <input type="search" name="buscar_vencidos" value="{{ request('buscar_vencidos') }}" placeholder="Buscar lotes vencidos...">
                    <select name="buscar_por_vencidos" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (['todos' => 'Buscar en todo', 'producto' => 'Producto', 'proveedor' => 'Proveedor', 'categoria' => 'Categoría', 'fecha' => 'Fecha'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('buscar_por_vencidos', 'todos') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                @else
                    <input type="hidden" name="buscar_vencidos" value="{{ request('buscar_vencidos') }}">
                    <input type="hidden" name="buscar_por_vencidos" value="{{ request('buscar_por_vencidos') }}">
                @endif
                @if (! $loop->first)
                    <input type="search" name="buscar_por_vencer" value="{{ request('buscar_por_vencer') }}" placeholder="Buscar lotes por vencer...">
                    <select name="buscar_por_vencer_por" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (['todos' => 'Buscar en todo', 'producto' => 'Producto', 'proveedor' => 'Proveedor', 'categoria' => 'Categoría', 'fecha' => 'Fecha'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('buscar_por_vencer_por', 'todos') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                @endif
            </x-list-filters>
                <div class="overflow-x-auto">
                    <table data-datatable data-filter-target="{{ $loop->first ? 'vencidos' : 'por_vencer' }}" data-ajax-url="{{ route('alertas.caducidad.index', ['tabla' => $loop->first ? 'vencidos' : 'por_vencer']) }}" class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Producto</th>
                                <th class="px-4 py-3">Cantidad comprada</th>
                                <th class="px-4 py-3">{{ $seccion['cantidadLabel'] }}</th>
                                <th class="px-4 py-3">Cantidad dañada</th>
                                <th class="px-4 py-3">Fecha de caducidad</th>
                                <th class="px-4 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($seccion['lotes'] as $lote)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-800">{{ $lote->producto?->nombre ?? 'Producto eliminado' }}</td>
                                    <td class="px-4 py-3">{{ $lote->tipo === 'compra' ? number_format((float) $lote->cantidad_ingresada, 2, ',', '.') : '—' }}</td>
                                    <td class="px-4 py-3 {{ $loop->parent->first ? 'text-red-700' : 'text-slate-700' }}">{{ number_format((float) $lote->cantidad_disponible, 2, ',', '.') }} {{ $lote->producto?->unidad_base }}</td>
                                    <td class="px-4 py-3">{{ number_format((float) ($lote->cantidad_danada ?? 0), 2, ',', '.') }} {{ $lote->producto?->unidad_base }}</td>
                                    <td class="px-4 py-3 {{ $loop->parent->first ? 'text-red-700' : 'text-amber-800' }}">{{ $lote->fecha_caducidad?->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3">
                                        @if ($lote->producto)
                                            <div class="flex justify-end gap-1">
                                                @can('ver productos')
                                                <a href="{{ route('productos.pdf', $lote->id_producto) }}" class="rounded-md p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900" title="Ver producto en PDF" aria-label="Ver producto en PDF">
                                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                    </svg>
                                                </a>
                                                @endcan
                                                @can('eliminar productos')
                                                <form action="{{ route('productos.destroy', $lote->id_producto) }}" method="POST" onsubmit="return confirm('¿Estás seguro de que deseas eliminar este producto?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-md p-2 text-red-600 hover:bg-red-50 hover:text-red-900" title="Eliminar producto" aria-label="Eliminar producto">
                                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a1 1 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                        </svg>
                                                    </button>
                                                </form>
                                                @endcan
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
        </section>
    @endforeach
@endsection
