@extends('layouts.app')

@section('title', 'Detalle del proveedor')
@section('page-title', 'Detalle del proveedor')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">{{ $proveedor->razon_social }}</h1>
            <p class="mt-1 text-sm text-slate-500">Proveedor #{{ $proveedor->id_proveedor }}</p>
        </div>
        <div class="flex gap-2">
            <x-button variant="secondary" href="{{ route('proveedores.edit', $proveedor->id_proveedor) }}">Editar proveedor</x-button>
            <x-button variant="secondary" href="{{ route('proveedores.index') }}">Volver</x-button>
        </div>
    </div>

    <x-card>
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Razón social</p>
                <p class="mt-1 font-medium text-slate-800">{{ $proveedor->razon_social }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">NIT</p>
                <p class="mt-1 font-medium text-slate-800">{{ $proveedor->nit ?: 'No registrado' }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Estado</p>
                <span class="mt-2 inline-flex rounded-full px-2.5 py-1 text-sm font-medium {{ $proveedor->activo ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                    {{ $proveedor->activo ? 'Activo' : 'Inactivo' }}
                </span>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Nombre de contacto</p>
                <p class="mt-1 font-medium text-slate-800">{{ $proveedor->contacto_nombre ?: 'No registrado' }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Correo</p>
                <p class="mt-1 font-medium text-slate-800">{{ $proveedor->correo ?: 'No registrado' }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Teléfono</p>
                <p class="mt-1 font-medium text-slate-800">{{ $proveedor->telefono ?: 'No registrado' }}</p>
            </div>
            <div class="sm:col-span-2">
                <p class="text-xs uppercase tracking-wide text-slate-500">Dirección</p>
                <p class="mt-1 break-words font-medium text-slate-800">{{ $proveedor->direccion ?: 'No registrada' }}</p>
            </div>
        </div>
    </x-card>
@endsection
