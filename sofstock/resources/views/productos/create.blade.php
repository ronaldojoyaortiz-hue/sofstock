
@extends('layouts.app')

@section('title', 'Nuevo producto')
@section('page-title', 'Nuevo producto')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Nuevo producto</h1>
        <p class="mt-1 text-sm text-slate-500">Crea un producto para agregarlo a tu inventario.</p>
    </div>

    <style>
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type="number"] {
            -moz-appearance: textfield;
            appearance: textfield;
        }
    </style>

    <x-card class="w-full">
        <form action="{{ route('productos.store') }}" method="POST" class="grid min-w-0 grid-cols-1 gap-4 sm:gap-5 md:grid-cols-2">
            @csrf

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 md:col-span-2">
                    <p class="font-semibold">No se pudo guardar el producto:</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-input name="nombre" label="Nombre" :value="old('nombre')" required />
            <x-input name="marca" label="Marca" :value="old('marca')" />
            <x-input name="precio_compra" label="Precio de compra" type="number" step="0.01" min="0" :value="old('precio_compra', '')" required />
            <x-input name="precio_base" label="Precio de venta" type="number" step="0.01" min="0" :value="old('precio_base', '')" required />
            <x-input name="cantidad_comprada" label="Cantidad comprada inicial" type="number" step="1" min="0" :value="old('cantidad_comprada', 0)" required />
            <x-input name="stock_minimo" label="Cantidad mínima para alerta" type="number" step="1" min="0" :value="old('stock_minimo', 0)" />
            <x-input name="fecha_caducidad" label="Caducidad de esta compra" type="date" :value="old('fecha_caducidad')" />
            <p class="text-xs text-slate-500 md:col-span-2">La cantidad inicial se registra como una compra y su fecha de caducidad queda asociada a ese lote.</p>
            <div class="min-w-0 md:col-span-2">
                <label for="descripcion" class="mb-1.5 block text-sm font-medium text-slate-700">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="3" class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm">{{ old('descripcion') }}</textarea>
            </div>

            <div>
                <label for="id_categoria" class="mb-1.5 block text-sm font-medium text-slate-700">Categoría</label>
                <select id="id_categoria" name="id_categoria" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-transparent focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <option value="">Seleccione una categoría</option>
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria->id_categoria }}" @selected(old('id_categoria') == $categoria->id_categoria)>{{ $categoria->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="id_proveedor" class="mb-1.5 block text-sm font-medium text-slate-700">Proveedor</label>
                <select id="id_proveedor" name="id_proveedor" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-transparent focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <option value="">Sin proveedor</option>
                    @foreach ($proveedores as $proveedor)
                        <option value="{{ $proveedor->id_proveedor }}" @selected(old('id_proveedor') == $proveedor->id_proveedor)>{{ $proveedor->razon_social }}</option>
                    @endforeach
                </select>
                @error('id_proveedor')
                    <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                <label class="inline-flex items-center gap-3 rounded-lg border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700">
                    <input type="hidden" name="activo" value="0">
                    <input type="checkbox" name="activo" value="1"
                        @checked(old('activo', '1') == '1')
                        class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    Producto activo
                </label>
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end md:col-span-2">
                <x-button variant="secondary" href="{{ route('productos.index') }}">Cancelar</x-button>
                <x-button type="submit">Guardar producto</x-button>
            </div>
        </form>
    </x-card>
@endsection
