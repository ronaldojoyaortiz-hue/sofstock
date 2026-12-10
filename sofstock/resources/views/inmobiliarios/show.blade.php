@extends('layouts.app')

@section('title', 'Detalle del inmueble')
@section('page-title', 'Detalle del inmueble')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm font-medium text-slate-500">Código {{ $inmobiliario->codigo }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-800">{{ $inmobiliario->tipo_inmueble }}</h1>
        </div>
        <div class="flex flex-wrap gap-3">
            <x-button variant="secondary" href="{{ route('inmuebles.index') }}">Volver al listado</x-button>
            <x-button href="{{ route('inmuebles.edit', $inmobiliario->id_inmueble) }}">Editar inmueble</x-button>
        </div>
    </div>

    <x-card>
        <div class="grid gap-x-8 gap-y-6 sm:grid-cols-2">
            <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tipo de inmueble</p><p class="mt-1 text-slate-800">{{ $inmobiliario->tipo_inmueble }}</p></div>
            <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Estado</p><p class="mt-1 text-slate-800">{{ $inmobiliario->estado }}</p></div>
            <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dirección</p><p class="mt-1 text-slate-800">{{ $inmobiliario->direccion }}</p></div>
            <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ciudad</p><p class="mt-1 text-slate-800">{{ $inmobiliario->ciudad }}</p></div>
            <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Área</p><p class="mt-1 text-slate-800">{{ $inmobiliario->area_m2 !== null ? number_format((float) $inmobiliario->area_m2, 2, ',', '.') . ' m²' : 'No especificada' }}</p></div>
            <div class="sm:col-span-2"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Descripción</p><p class="mt-1 whitespace-pre-line text-slate-800">{{ $inmobiliario->descripcion ?: 'Sin descripción.' }}</p></div>
            <div class="sm:col-span-2"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Observaciones</p><p class="mt-1 whitespace-pre-line text-slate-800">{{ $inmobiliario->observaciones ?: 'Sin observaciones.' }}</p></div>
        </div>
    </x-card>

    <section class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-card>
            <h2 class="text-lg font-semibold text-slate-800">Espacios del inmueble</h2>
            <p class="mt-1 text-sm text-slate-500">Registra áreas del establecimiento; todas comparten el mismo inmueble y contrato.</p>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($inmobiliario->espacios as $espacio)
                    <li class="py-3">
                        <p class="font-medium text-slate-800">{{ $espacio->nombre }}</p>
                        @if ($espacio->descripcion)
                            <p class="text-sm text-slate-500">{{ $espacio->descripcion }}</p>
                        @endif
                    </li>
                @empty
                    <li class="py-3 text-sm text-slate-500">Aún no se han registrado espacios.</li>
                @endforelse
            </ul>
            @if (auth()->user()?->esAdministrador() || auth()->user()?->can('crear inmuebles'))
                <form action="{{ route('inmuebles.espacios.store', $inmobiliario->id_inmueble) }}" method="POST" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                    @csrf
                    <div>
                        <label for="espacio_nombre" class="mb-1 block text-sm font-medium text-slate-700">Agregar espacio</label>
                        <input id="espacio_nombre" name="nombre" maxlength="100" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm" placeholder="Panadería, cocina, baño...">
                    </div>
                    <div>
                        <label for="espacio_descripcion" class="mb-1 block text-sm font-medium text-slate-700">Descripción (opcional)</label>
                        <textarea id="espacio_descripcion" name="descripcion" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"></textarea>
                    </div>
                    <x-button type="submit">Guardar espacio</x-button>
                </form>
            @endif
        </x-card>

        @if (auth()->user()?->esAdministrador() || auth()->user()?->can('ver contratos'))
            <x-card>
                <h2 class="text-lg font-semibold text-slate-800">Contratos de arrendamiento</h2>
                <ul class="mt-4 divide-y divide-slate-100">
                    @forelse ($inmobiliario->contratos->where('tipo_contrato', 'Arrendamiento') as $contrato)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p class="font-medium text-slate-800">{{ $contrato->numero_contrato }}</p>
                                <p class="text-sm text-slate-500">{{ $contrato->nombre_contraparte }} · {{ $contrato->estado }}</p>
                            </div>
                            <x-button variant="secondary" href="{{ route('inmuebles.contratos.inventario.index', [$inmobiliario->id_inmueble, $contrato->id_contrato]) }}">Inventario</x-button>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-slate-500">No hay contratos de arrendamiento para este inmueble.</li>
                    @endforelse
                </ul>
            </x-card>
        @endif
    </section>

    @if ($inmobiliario->archivos)
        <x-card class="mt-6">
            <h2 class="text-xl font-bold text-slate-800">Archivos del inmueble</h2>
            <ul class="mt-4 divide-y divide-slate-100">
                @foreach ($inmobiliario->archivos as $indice => $archivo)
                    <li class="py-3 first:pt-0">
                        <a class="text-primary-600 hover:text-primary-800" href="{{ route('inmuebles.archivos.show', [$inmobiliario->id_inmueble, $indice]) }}" target="_blank" rel="noopener">
                            {{ $archivo['name'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif

@endsection
