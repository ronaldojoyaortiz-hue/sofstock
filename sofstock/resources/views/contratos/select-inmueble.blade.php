@extends('layouts.app')

@section('title', 'Seleccionar inmueble')
@section('page-title', 'Registrar contrato')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Registrar contrato</h1>
        <p class="mt-1 text-sm text-slate-500">Selecciona uno o varios inmuebles relacionados con el contrato.</p>
    </div>

    <x-card class="max-w-2xl">
        @if ($inmuebles->isEmpty())
            <p class="text-sm text-slate-600">
                No hay inmuebles registrados. Registra un inmueble antes de crear un contrato.
            </p>
            <div class="mt-5">
                <x-button href="{{ route('inmuebles.create') }}">Registrar inmueble</x-button>
            </div>
        @else
            @php($inmueblesSeleccionados = array_map('strval', old('inmuebles', [])))
            <form action="{{ route('contratos.select-inmueble') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <div class="relative min-w-0" x-data="{ open: false, selected: @js($inmueblesSeleccionados) }" @click.outside="open = false">
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Inmuebles relacionados</label>
                        <button type="button" @click="open = !open" :aria-expanded="open" class="flex w-full items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-left text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500">
                            <span x-text="selected.length ? selected.length + ' inmuebles seleccionados' : 'Seleccionar inmuebles'"></span>
                            <svg class="h-4 w-4 shrink-0 transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7" /></svg>
                        </button>
                        <div x-show="open" x-cloak class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white p-2 shadow-lg">
                        @foreach ($inmuebles as $inmueble)
                            <label class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <input x-model="selected" type="checkbox" name="inmuebles[]" value="{{ $inmueble->id_inmueble }}"
                                    @checked(in_array((string) $inmueble->id_inmueble, $inmueblesSeleccionados, true))
                                    class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                <span>{{ $inmueble->codigo }} · {{ $inmueble->direccion }}, {{ $inmueble->ciudad }}</span>
                            </label>
                        @endforeach
                        </div>
                        @error('inmuebles')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        @error('inmuebles.*')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <x-button variant="secondary" href="{{ route('contratos.index') }}">Volver a contratos</x-button>
                    <x-button type="submit">Continuar</x-button>
                </div>
            </form>
        @endif
    </x-card>
@endsection
