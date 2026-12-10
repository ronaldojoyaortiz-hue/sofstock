@extends('layouts.app')

@section('title', 'Productos')
@section('page-title', 'Productos')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Productos</h1>
            <p class="mt-1 text-sm text-slate-500">Lista de productos en tu inventario.</p>
        </div>
    </div>

    <x-list-filters :action="route('productos.index')" :filters="$filtros" :has-filters="$hayFiltros" :result-count="$productos->total()" search-placeholder="Buscar productos...">
        <select name="buscar_por" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            @foreach (['todos' => 'Todos los campos', 'id' => 'ID', 'nombre' => 'Nombre', 'marca' => 'Marca', 'descripcion' => 'Descripción'] as $value => $label)
                <option value="{{ $value }}" @selected(($filtros['buscar_por'] ?? 'todos') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="categoria" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Todas las categorías</option>
            @foreach ($categoriasFiltro as $categoria)
                <option value="{{ $categoria->id_categoria }}" @selected(($filtros['categoria'] ?? '') == $categoria->id_categoria)>{{ $categoria->nombre }}</option>
            @endforeach
        </select>
        <select name="estado" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Todos los estados</option>
            <option value="activo" @selected(($filtros['estado'] ?? '') === 'activo')>Activo</option>
            <option value="inactivo" @selected(($filtros['estado'] ?? '') === 'inactivo')>Inactivo</option>
        </select>
    </x-list-filters>

    <x-card class="w-full max-w-6xl">
<div class="overflow-x-auto">
                <table data-datatable data-ajax-url="{{ route('productos.index') }}"
                    class="min-w-[900px] w-full divide-y divide-slate-200"





                >
                    <thead class="bg-slate-100">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">ID</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Nombre</th>
                            <th scope="col" class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-slate-500">Cantidad comprada</th>
                            <th scope="col" class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-slate-500">Cantidad dañada</th>
                            <th scope="col" class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-slate-500">Cantidad disponible</th>
                            <th scope="col" class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-slate-500">Precio de compra</th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">Estado</th>
                            <th scope="col" class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-slate-500">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($productos as $producto)
                            <tr class="hover:bg-slate-50">
                                <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600">{{ $producto->id }}</td>
                                <td class="px-6 py-4 text-sm font-medium text-slate-800">{{ $producto->nombre }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-right text-sm text-slate-600">{{ number_format((float) ($producto->cantidad_comprada ?? 0), 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-right text-sm text-slate-600">{{ number_format((float) ($producto->cantidad_danada ?? 0), 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-right text-sm text-slate-600">{{ number_format((float) $producto->stock_actual, 0, ',', '.') }} {{ $producto->unidad_base }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-right text-sm text-slate-600">${{ number_format((float) ($producto->precio_compra ?? 0), 2, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $producto->estado === 'Disponible' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $producto->estado }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <div class="flex justify-end gap-1">
                                        @can('ver productos')
                                        <a href="{{ route('productos.show', $producto->id) }}" class="rounded-md p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900" title="Ver detalle del producto" aria-label="Ver detalle del producto">
                                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                        </a>
                                        @endcan
                                        @can('editar productos')
                                        <a href="{{ route('productos.edit', $producto->id) }}" class="rounded-md p-2 text-blue-600 hover:bg-blue-50 hover:text-blue-900" title="Editar producto" aria-label="Editar producto">
                                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.5 2.5a1.414 1.414 0 012 2L12 13l-4 1 1-4 9.5-7.5z"></path>
                                            </svg>
                                        </a>
                                        @endcan
                                        @can('eliminar productos')
                                        <form action="{{ route('productos.destroy', $producto->id) }}" method="POST" onsubmit="return confirm('¿Estás seguro de que deseas eliminar este producto?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-md p-2 text-red-600 hover:bg-red-50 hover:text-red-900" title="Eliminar producto" aria-label="Eliminar producto">
                                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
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
