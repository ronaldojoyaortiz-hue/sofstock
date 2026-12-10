@extends('layouts.app')

@section('title', 'Detalle del contrato')
@section('page-title', 'Detalle del contrato')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm text-slate-500">Inmueble {{ $inmobiliario->codigo }} · {{ $inmobiliario->direccion }}, {{ $inmobiliario->ciudad }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-800">Contrato {{ $contrato->numero_contrato }}</h1>
            <p class="mt-1 text-sm text-slate-500">ID interno: {{ $contrato->id_contrato }}</p>
        </div>
        <div class="flex gap-3">
            <x-button variant="secondary" href="{{ route('inmuebles.contratos.index', $inmobiliario->id_inmueble) }}">Volver a contratos</x-button>
            <x-button variant="secondary" href="{{ route('inmuebles.contratos.pdf', [$inmobiliario->id_inmueble, $contrato->id_contrato]) }}">Ver PDF</x-button>
            @if ($contrato->tipo_contrato === 'Arrendamiento')
                <x-button href="{{ route('inmuebles.contratos.inventario.index', [$inmobiliario->id_inmueble, $contrato->id_contrato]) }}">Inventario del arrendamiento</x-button>
            @endif
        </div>
    </div>

    <x-card>
        <dl class="grid gap-x-8 gap-y-6 sm:grid-cols-2">
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tipo</dt><dd class="mt-1 text-slate-800">{{ $contrato->tipo_contrato }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Estado</dt><dd class="mt-1 text-slate-800">{{ $contrato->estado }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Contraparte</dt><dd class="mt-1 text-slate-800">{{ $contrato->nombre_contraparte }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Cuenta del arrendatario</dt><dd class="mt-1 text-slate-800">{{ $contrato->arrendatario?->correo ?? 'Sin cuenta vinculada' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Cargo</dt><dd class="mt-1 text-slate-800">{{ $contrato->cargo_contraparte ?: 'No especificado' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Documento</dt><dd class="mt-1 text-slate-800">{{ $contrato->tipo_documento_contraparte }} {{ $contrato->documento_contraparte ?: 'No especificado' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Fecha de inicio</dt><dd class="mt-1 text-slate-800">{{ $contrato->fecha_inicio->format('d/m/Y') }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Fecha de finalización</dt><dd class="mt-1 text-slate-800">{{ $contrato->fecha_fin?->format('d/m/Y') ?? 'Sin fecha de finalización' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Valor</dt><dd class="mt-1 text-slate-800">{{ $contrato->valor !== null ? '$' . number_format((float) $contrato->valor, 2, ',', '.') : 'No especificado' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Lugar de firma</dt><dd class="mt-1 text-slate-800">{{ $contrato->lugar_firma ?: 'No especificado' }}</dd></div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Inmuebles relacionados</dt>
                <dd class="mt-1 text-slate-800">
                    @forelse ($contrato->inmuebles as $inmuebleRelacionado)
                        <span class="mr-2 inline-flex rounded-full bg-slate-100 px-3 py-1 text-sm">{{ $inmuebleRelacionado->codigo }} · {{ $inmuebleRelacionado->direccion }}, {{ $inmuebleRelacionado->ciudad }}</span>
                    @empty
                        {{ $inmobiliario->codigo }} · {{ $inmobiliario->direccion }}, {{ $inmobiliario->ciudad }}
                    @endforelse
                </dd>
            </div>
            <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Objeto</dt><dd class="mt-1 whitespace-pre-line text-slate-800">{{ $contrato->objeto ?: 'Sin información.' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Obligaciones</dt><dd class="mt-1 whitespace-pre-line text-slate-800">{{ $contrato->obligaciones ?: 'Sin información.' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Cláusulas</dt><dd class="mt-1 whitespace-pre-line text-slate-800">{{ $contrato->clausulas ?: 'Sin información.' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Observaciones</dt><dd class="mt-1 whitespace-pre-line text-slate-800">{{ $contrato->observaciones ?: 'Sin observaciones.' }}</dd></div>
        </dl>
    </x-card>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-4 text-lg font-semibold text-slate-800">Historial de actas</h2>
        @if ($contrato->actas->isEmpty())
            <p class="text-sm text-slate-500">Este contrato no tiene actas asociadas.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Tipo</th>
                            <th class="px-4 py-3">Número / código</th>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($contrato->actas as $acta)
                            <tr>
                                <td class="px-4 py-3">
                                    {{ [
                                        'entrega' => 'Acta de entrega',
                                        'recibo' => 'Acta de recibo',
                                        'junta_directiva' => 'Junta directiva',
                                        'asamblea' => 'Asamblea',
                                        'inventario' => 'Acta de inventario',
                                        'devolucion' => 'Acta de devolución',
                                    ][ $acta->tipo_acta ] ?? $acta->tipo_acta }}
                                </td>
                                <td class="px-4 py-3">{{ $acta->codigo }}</td>
                                <td class="px-4 py-3">{{ $acta->fecha?->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('actas.show', $acta->id) }}" class="inline-flex rounded-md p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900" title="Consultar detalle del acta" aria-label="Consultar detalle del acta">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
