@extends('layouts.app')

@section('title', 'Editar rol')
@section('page-title', 'Editar rol')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Editar rol</h1>
        <p class="mt-1 text-sm text-slate-500">Modifica los detalles del rol.</p>
    </div>

    <x-card class="w-full">
        <form action="{{ route('roles.update', $rol->id_rol) }}" method="POST" class="grid min-w-0 grid-cols-1 gap-5">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <p class="font-semibold">No se pudo actualizar el rol:</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-input name="nombre_rol" label="Nombre" :value="old('nombre_rol', $rol->nombre_rol)" required />

            <div>
                <label for="descripcion" class="mb-1.5 block text-sm font-medium text-slate-700">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="4" class="w-full min-w-0 resize-y rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 transition placeholder:text-slate-400 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-primary-500">{{ old('descripcion', $rol->descripcion) }}</textarea>
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <x-button variant="secondary" href="{{ route('roles.index') }}">Volver a roles</x-button>
                <x-button type="submit">Actualizar rol</x-button>
            </div>
        </form>
    </x-card>
@endsection
