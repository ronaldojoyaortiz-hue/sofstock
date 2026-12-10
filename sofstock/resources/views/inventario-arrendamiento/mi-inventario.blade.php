@extends('layouts.app')

@section('title', 'Mi inventario arrendado')
@section('page-title', 'Mi inventario arrendado')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Mi inventario arrendado</h1>
        <p class="mt-1 text-sm text-slate-500">Consulta los bienes asociados a tus contratos de arrendamiento.</p>
    </div>

    @forelse ($contratos as $contrato)
        <section class="mb-6">
            <div class="mb-3">
                <h2 class="text-lg font-semibold text-slate-800">Contrato {{ $contrato->numero_contrato }}</h2>
                <p class="text-sm text-slate-500">
                    {{ $contrato->inmueble?->codigo }} · {{ $contrato->inmueble?->direccion }},
                    {{ $contrato->inmueble?->ciudad }} · Estado: {{ $contrato->estado }}
                </p>
            </div>
            <x-card :padding="false">
                @if ($contrato->inventarios->isEmpty())
                    <p class="p-5 text-sm text-slate-500">No hay bienes registrados en este inventario.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Bien</th>
                                    <th class="px-5 py-3">Espacio / ubicación</th>
                                    <th class="px-5 py-3">Cantidad</th>
                                    <th class="px-5 py-3">Estado</th>
                                    <th class="px-5 py-3">Observaciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($contrato->inventarios as $item)
                                    <tr>
                                        <td class="px-5 py-3">
                                            <p class="font-medium text-slate-800">{{ $item->nombre }}</p>
                                            @if ($item->descripcion)
                                                <p class="text-slate-500">{{ $item->descripcion }}</p>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3">{{ $item->espacio?->nombre ?? 'Establecimiento completo / sin especificar' }}</td>
                                        <td class="px-5 py-3">{{ rtrim(rtrim(number_format((float) $item->cantidad, 2, '.', ''), '0'), '.') }} {{ $item->unidad }}</td>
                                        <td class="px-5 py-3">{{ $item->estado }}</td>
                                        <td class="px-5 py-3">{{ $item->observaciones ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </section>
    @empty
        <x-card>
            <p class="text-sm text-slate-500">No hay contratos de arrendamiento vinculados a tu cuenta.</p>
        </x-card>
    @endforelse
@endsection
