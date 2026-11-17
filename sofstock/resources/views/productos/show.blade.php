@extends('layouts.app')

@section('title', 'Detalle del producto')
@section('page-title', 'Detalle del producto')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">{{ $producto->nombre }}</h1>
            <p class="mt-1 text-sm text-slate-500">Producto #{{ $producto->id }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <x-button variant="secondary" href="{{ route('productos.index') }}">Volver a productos</x-button>
            <x-button href="{{ route('productos.edit', $producto->id) }}">Editar producto</x-button>
        </div>
    </div>

    <x-card>
        <div class="grid min-w-0 grid-cols-1 gap-6 sm:grid-cols-2">
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Estado</p>
                <span class="mt-2 inline-flex rounded-full px-2.5 py-1 text-sm font-medium {{ $producto->estado === 'Disponible' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $producto->estado }}</span>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Nombre</p>
                <p class="mt-1 font-medium text-slate-800">{{ $producto->nombre }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Descripción</p>
                <p class="mt-1 break-words font-medium text-slate-800">{{ $producto->descripcion ?: 'No registrada' }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Marca</p>
                <p class="mt-1 font-medium text-slate-800">{{ $producto->marca ?: 'No registrada' }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Categoría</p>
                <p class="mt-1 font-medium text-slate-800">{{ $producto->categoria?->nombre ?? 'Sin categoría' }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Proveedor</p>
                <p class="mt-1 font-medium text-slate-800">{{ $producto->proveedor?->razon_social ?? 'Sin proveedor' }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Precio base</p>
                <p class="mt-1 font-medium text-slate-800">${{ number_format((float) $producto->precio_base, 2, ',', '.') }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Stock actual</p>
                <p class="mt-1 font-medium text-slate-800">{{ number_format((float) $producto->stock_actual, 2, ',', '.') }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Stock mínimo</p>
                <p class="mt-1 font-medium text-slate-800">{{ number_format((float) $producto->stock_minimo, 2, ',', '.') }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Fecha de caducidad</p>
                <p class="mt-1 font-medium text-slate-800">{{ $producto->fecha_caducidad?->format('d/m/Y') ?? 'No registrada' }}</p>
            </div>
        </div>
    </x-card>
@endsection
