@extends('layouts.app')

@section('title', 'Consultas')
@section('page-title', 'Consultas')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Consultas</h1>
        <p class="mt-1 text-sm text-slate-500">Elige un módulo para abrir sus filtros. Los registros solo aparecerán cuando realices una búsqueda.</p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($modulos as $modulo)
            <a href="{{ $modulo['ruta'] }}" class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-primary-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-primary-500">
                <div class="flex items-start gap-4">
                    <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-700">
                        @include('layouts.partials.icons', ['icon' => $modulo['icono']])
                    </span>
                    <div>
                        <h2 class="font-semibold text-slate-800 group-hover:text-primary-700">{{ $modulo['titulo'] }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $modulo['descripcion'] }}</p>
                    </div>
                </div>
                <span class="mt-4 inline-block text-sm font-medium text-primary-700">Abrir filtros <span aria-hidden="true">→</span></span>
            </a>
        @endforeach
    </div>
@endsection
