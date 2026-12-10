@extends('layouts.app')

@section('title', 'Inventario del arrendamiento')
@section('page-title', 'Inventario del arrendamiento')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm text-slate-500">Inmueble {{ $inmobiliario->codigo }} · Contrato {{ $contrato->numero_contrato }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-800">Inventario del arrendamiento</h1>
            <p class="mt-1 text-sm text-slate-500">Un inventario para todo el establecimiento. La ubicación es opcional.</p>
        </div>
        <x-button variant="secondary" href="{{ route('inmuebles.contratos.show', [$inmobiliario->id_inmueble, $contrato->id_contrato]) }}">Volver al contrato</x-button>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold">Revisa los datos:</p>
            <ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <x-card class="mb-6">
        <h2 class="text-lg font-semibold text-slate-800">Registrar producto o bien</h2>
        <form action="{{ route('inmuebles.contratos.inventario.store', [$inmobiliario->id_inmueble, $contrato->id_contrato]) }}" method="POST" class="mt-4 grid gap-4 sm:grid-cols-2">
            @csrf
            <div>
                <label for="nombre" class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
                <input id="nombre" name="nombre" value="{{ old('nombre') }}" maxlength="150" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="id_espacio" class="mb-1 block text-sm font-medium text-slate-700">Espacio o ubicación (opcional)</label>
                <select id="id_espacio" name="id_espacio" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">Establecimiento completo / sin especificar</option>
                    @foreach ($espacios as $espacio)
                        <option value="{{ $espacio->id_espacio }}" @selected((string) old('id_espacio') === (string) $espacio->id_espacio)>{{ $espacio->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="cantidad" class="mb-1 block text-sm font-medium text-slate-700">Cantidad</label>
                <input id="cantidad" name="cantidad" type="number" min="0.01" step="0.01" value="{{ old('cantidad', '1') }}" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="unidad" class="mb-1 block text-sm font-medium text-slate-700">Unidad (opcional)</label>
                <input id="unidad" name="unidad" value="{{ old('unidad') }}" maxlength="30" placeholder="unidad, juego, kg..." class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="estado" class="mb-1 block text-sm font-medium text-slate-700">Estado</label>
                <select id="estado" name="estado" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                    @foreach (['Bueno', 'Regular', 'Malo'] as $estado)
                        <option value="{{ $estado }}" @selected(old('estado', 'Bueno') === $estado)>{{ $estado }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="descripcion" class="mb-1 block text-sm font-medium text-slate-700">Descripción (opcional)</label>
                <input id="descripcion" name="descripcion" value="{{ old('descripcion') }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label for="observaciones" class="mb-1 block text-sm font-medium text-slate-700">Observaciones (opcional)</label>
                <textarea id="observaciones" name="observaciones" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">{{ old('observaciones') }}</textarea>
            </div>
            <div class="sm:col-span-2">
                <x-button type="submit">Agregar al inventario</x-button>
            </div>
        </form>
    </x-card>

    <section class="space-y-4">
        <h2 class="text-lg font-semibold text-slate-800">Bienes registrados ({{ $inventarios->count() }})</h2>
        @forelse ($inventarios as $item)
            <x-card>
                <form action="{{ route('inmuebles.contratos.inventario.update', [$inmobiliario->id_inmueble, $contrato->id_contrato, $item->id_inventario]) }}" method="POST" class="grid gap-4 sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="nombre-{{ $item->id_inventario }}" class="mb-1 block text-sm font-medium text-slate-700">Nombre</label>
                        <input id="nombre-{{ $item->id_inventario }}" name="nombre" value="{{ $item->nombre }}" maxlength="150" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="espacio-{{ $item->id_inventario }}" class="mb-1 block text-sm font-medium text-slate-700">Espacio o ubicación</label>
                        <select id="espacio-{{ $item->id_inventario }}" name="id_espacio" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                            <option value="">Establecimiento completo / sin especificar</option>
                            @foreach ($espacios as $espacio)
                                <option value="{{ $espacio->id_espacio }}" @selected((int) $item->id_espacio === (int) $espacio->id_espacio)>{{ $espacio->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="cantidad-{{ $item->id_inventario }}" class="mb-1 block text-sm font-medium text-slate-700">Cantidad</label>
                        <input id="cantidad-{{ $item->id_inventario }}" name="cantidad" type="number" min="0.01" step="0.01" value="{{ $item->cantidad }}" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="unidad-{{ $item->id_inventario }}" class="mb-1 block text-sm font-medium text-slate-700">Unidad</label>
                        <input id="unidad-{{ $item->id_inventario }}" name="unidad" value="{{ $item->unidad }}" maxlength="30" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="estado-{{ $item->id_inventario }}" class="mb-1 block text-sm font-medium text-slate-700">Estado</label>
                        <select id="estado-{{ $item->id_inventario }}" name="estado" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                            @foreach (['Bueno', 'Regular', 'Malo'] as $estado)
                                <option value="{{ $estado }}" @selected($item->estado === $estado)>{{ $estado }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="descripcion-{{ $item->id_inventario }}" class="mb-1 block text-sm font-medium text-slate-700">Descripción</label>
                        <input id="descripcion-{{ $item->id_inventario }}" name="descripcion" value="{{ $item->descripcion }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="observaciones-{{ $item->id_inventario }}" class="mb-1 block text-sm font-medium text-slate-700">Observaciones</label>
                        <textarea id="observaciones-{{ $item->id_inventario }}" name="observaciones" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm">{{ $item->observaciones }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <x-button type="submit" variant="secondary">Guardar cambios</x-button>
                    </div>
                </form>
            </x-card>
        @empty
            <x-card><p class="text-sm text-slate-500">Todavía no hay bienes registrados para este contrato.</p></x-card>
        @endforelse
    </section>
@endsection
