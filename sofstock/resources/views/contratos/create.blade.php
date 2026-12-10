@extends('layouts.app')

@section('title', 'Nuevo contrato')
@section('page-title', 'Nuevo contrato')

@section('content')
    <div class="mb-6">
        <p class="text-sm text-slate-500">Inmueble {{ $inmobiliario->codigo }} · {{ $inmobiliario->direccion }}, {{ $inmobiliario->ciudad }}</p>
        <h1 class="mt-1 text-2xl font-bold text-slate-800">Registrar contrato</h1>
    </div>
    <x-card class="w-full">
@php
    $valorContrato = old('valor');
@endphp

<style>
    .contract-document {
        box-sizing: border-box;
        width: min(100%, 210mm);
        min-height: 297mm;
        margin: 0 auto;
        padding: 22mm 20mm;
        background: #fff;
        color: #1f2937;
        font-family: "Times New Roman", Times, serif;
        font-size: 12pt;
        line-height: 1.5;
        box-shadow: 0 8px 24px rgb(15 23 42 / 10%);
    }

    .contract-document input:not([type="checkbox"]),
    .contract-document select,
    .contract-document textarea {
        width: 100%;
        border: 0;
        border-bottom: 1px solid #9ca3af;
        border-radius: 0;
        background: transparent;
        padding: 4px 0;
        color: inherit;
        font: inherit;
        box-shadow: none;
    }

    .contract-document textarea {
        min-height: 84px;
        border: 1px solid #9ca3af;
        padding: 8px;
        resize: vertical;
    }

    .contract-document input:focus,
    .contract-document select:focus,
    .contract-document textarea:focus {
        outline: 2px solid #2563eb;
        outline-offset: 2px;
    }

    .contract-document .contract-section {
        padding-top: 16px;
    }

    .contract-document .contract-signers {
        border: 0;
        padding: 0;
    }

    .contract-document fieldset {
        border: 0;
        padding: 0;
    }

    @page {
        size: A4 portrait;
        margin: 0;
    }

    @media print {
        body * { visibility: hidden; }
        .contract-document, .contract-document * { visibility: visible; }
        .contract-document {
            position: absolute;
            inset: 0 auto auto 0;
            width: 210mm;
            min-height: 297mm;
            border: 0;
            box-shadow: none;
            background: #fff;
            color: #111827;
        }
        .contract-document input,
        .contract-document select,
        .contract-document textarea {
            color: #111827;
            color-scheme: light;
        }
        .contract-document .no-print,
        .contract-document #roles_firmantes,
        .contract-document details,
        .contract-document legend {
            display: none !important;
        }
    }
</style>

<form action="{{ route('inmuebles.contratos.store', $inmobiliario->id_inmueble) }}" method="POST" class="space-y-5">
    @csrf

    @foreach ($inmueblesSeleccionados as $inmuebleSeleccionado)
        <input type="hidden" name="inmuebles[]" value="{{ $inmuebleSeleccionado->id_inmueble }}">
    @endforeach

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold">Revisa los datos del contrato:</p>
            <ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="contract-document space-y-7">
        <header class="pb-5 text-center">
            <p class="text-sm uppercase tracking-widest">Documento contractual</p>
            <h1 class="mt-3 text-2xl font-bold text-blue-900">CONTRATO <span id="contract-type-title">{{ old('tipo_contrato', 'Arrendamiento') }}</span></h1>
            <div class="mt-5 grid gap-5 text-left sm:grid-cols-2">
                <div>
                    <label for="numero_contrato" class="mb-1 block font-semibold">Número de contrato</label>
                    <input id="numero_contrato" name="numero_contrato" value="{{ old('numero_contrato', '') }}" maxlength="50" required placeholder="Escribe el número del contrato">
                </div>
                <div>
                    <label for="tipo_contrato" class="mb-1 block font-semibold">Tipo de contrato</label>
                    <select id="tipo_contrato" name="tipo_contrato" required>
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo }}" @selected(old('tipo_contrato', 'Arrendamiento') === $tipo)>{{ $tipo }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </header>

        <section class="contract-section space-y-5">
            <h2 class="text-lg font-bold">Identificación de las partes y del inmueble</h2>
            <p>En {{ $inmobiliario->ciudad }}, las partes que suscriben este contrato dejan constancia de los siguientes datos:</p>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="nombre_contraparte" class="mb-1 block font-semibold">Nombre de la contraparte</label>
                    <input id="nombre_contraparte" name="nombre_contraparte" value="{{ old('nombre_contraparte', '') }}" maxlength="150" required placeholder="Nombre completo o razón social">
                </div>
                <div>
                    <label for="cargo_contraparte" class="mb-1 block font-semibold">Cargo o representación</label>
                    <input id="cargo_contraparte" name="cargo_contraparte" value="{{ old('cargo_contraparte', '') }}" maxlength="150" required placeholder="Cargo de quien representa">
                </div>
                <div>
                    <label for="tipo_documento_contraparte" class="mb-1 block font-semibold">Tipo de documento</label>
                    <select id="tipo_documento_contraparte" name="tipo_documento_contraparte">
                        <option value="">Seleccione un tipo</option>
                        @foreach ($tiposDocumento as $tipoDocumento)
                            <option value="{{ $tipoDocumento }}" @selected(old('tipo_documento_contraparte', '') === $tipoDocumento)>{{ $tipoDocumento }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="documento_contraparte" class="mb-1 block font-semibold">Número de documento</label>
                    <input id="documento_contraparte" name="documento_contraparte" value="{{ old('documento_contraparte', '') }}" maxlength="50" placeholder="Número de identificación">
                </div>
                <div class="sm:col-span-2">
                    <label for="id_arrendatario" class="mb-1 block font-semibold">Cuenta del arrendatario</label>
                    <select id="id_arrendatario" name="id_arrendatario">
                        <option value="">Seleccione la cuenta vinculada</option>
                        @foreach ($arrendatarios as $arrendatario)
                            <option value="{{ $arrendatario->id }}" @selected((string) old('id_arrendatario') === (string) $arrendatario->id)>
                                {{ trim($arrendatario->nombre.' '.$arrendatario->apellido) }} · {{ $arrendatario->correo }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-sm text-slate-500">Necesaria para que el arrendatario consulte únicamente el inventario de este contrato.</p>
                </div>
            </div>
            <div class="rounded border border-gray-300 p-3">
                <p class="font-semibold">Inmueble relacionado</p>
                <p>{{ $inmobiliario->codigo }} · {{ $inmobiliario->direccion }}, {{ $inmobiliario->ciudad }}</p>
            </div>
        </section>

        <section class="contract-section space-y-5">
            <h2 class="text-lg font-bold">Condiciones del contrato</h2>
            <div>
                <label for="objeto" class="mb-1 block font-semibold">Primera. Objeto del contrato</label>
                <textarea id="objeto" name="objeto" rows="4" placeholder="Describe qué acuerdan las partes...">{{ old('objeto', '') }}</textarea>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="fecha_inicio" class="mb-1 block font-semibold">Fecha de inicio</label>
                    <input id="fecha_inicio" name="fecha_inicio" type="date" value="{{ old('fecha_inicio', '') }}" required>
                </div>
                <div>
                    <label for="fecha_fin" class="mb-1 block font-semibold">Fecha de finalización</label>
                    <input id="fecha_fin" name="fecha_fin" type="date" value="{{ old('fecha_fin', '') }}">
                </div>
                <div>
                    <label for="valor" class="mb-1 block font-semibold">Valor acordado</label>
                    <input id="valor" name="valor" type="text" inputmode="decimal" value="{{ $valorContrato ?? '' }}" placeholder="Ej. 1.000.000">
                </div>
                <div>
                    <label for="lugar_firma" class="mb-1 block font-semibold">Lugar de firma</label>
                    <input id="lugar_firma" name="lugar_firma" value="{{ old('lugar_firma', $inmobiliario->ciudad) }}" maxlength="150" placeholder="Ciudad o municipio">
                </div>
            </div>
            <div>
                <label for="obligaciones" class="mb-1 block font-semibold">Segunda. Obligaciones de las partes</label>
                <textarea id="obligaciones" name="obligaciones" rows="5" placeholder="Especifica las obligaciones acordadas por cada parte...">{{ old('obligaciones', '') }}</textarea>
            </div>
            <div>
                <label for="clausulas" class="mb-1 block font-semibold">Tercera. Cláusulas adicionales</label>
                <textarea id="clausulas" name="clausulas" rows="5" placeholder="Añade condiciones, forma de pago, terminación u otras cláusulas...">{{ old('clausulas', '') }}</textarea>
            </div>
            <div>
                <label for="observaciones" class="mb-1 block font-semibold">Observaciones</label>
                <textarea id="observaciones" name="observaciones" rows="3" placeholder="Observaciones adicionales">{{ old('observaciones', '') }}</textarea>
            </div>
        </section>

        <section class="contract-section space-y-4">
            <div>
                <label for="estado" class="mb-1 block font-semibold">Estado interno del contrato</label>
                <select id="estado" name="estado" required>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado }}" @selected(old('estado', 'Vigente') === $estado)>{{ $estado }}</option>
                    @endforeach
                </select>
            </div>
            <p>Leído el presente documento, las partes manifiestan su aceptación y firman en el lugar y fecha indicados.</p>
            <div class="contract-signers">
                @include('actas._firmantes')
            </div>
        </section>

        <div class="no-print flex flex-col-reverse gap-3 pt-5 sm:flex-row sm:justify-end">
            <x-button variant="secondary" href="{{ route('inmuebles.contratos.index', $inmobiliario->id_inmueble) }}">Cancelar</x-button>
            <x-button type="submit">Guardar</x-button>
        </div>
    </section>
</form>

<script>
    (() => {
        const type = document.getElementById('tipo_contrato');
        const title = document.getElementById('contract-type-title');
        const tenant = document.getElementById('id_arrendatario');
        if (!type || !title || !tenant) return;

        const updateContractType = () => {
            title.textContent = type.value;
            tenant.required = type.value === 'Arrendamiento';
        };

        type.addEventListener('change', updateContractType);
        updateContractType();
    })();
</script>
    </x-card>
@endsection
