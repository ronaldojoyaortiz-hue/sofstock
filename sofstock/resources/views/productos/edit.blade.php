@extends('layouts.app')

@section('title', 'Editar producto')
@section('page-title', 'Editar producto')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Editar producto</h1>
        <p class="mt-1 text-sm text-slate-500">Actualiza la información del producto.</p>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-card>
            <p class="text-xs uppercase tracking-wide text-slate-500">Cantidad comprada</p>
            <p class="mt-1 text-xl font-semibold text-slate-800">{{ number_format((float) ($producto->cantidad_comprada ?? 0), 0, ',', '.') }}</p>
        </x-card>
        <x-card>
            <p class="text-xs uppercase tracking-wide text-slate-500">Cantidad disponible</p>
            <p class="mt-1 text-xl font-semibold text-slate-800">{{ number_format((float) $producto->stock_actual, 0, ',', '.') }}</p>
        </x-card>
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
        <form action="{{ route('productos.update', $producto->id) }}" method="POST" class="grid min-w-0 grid-cols-1 gap-4 sm:gap-5 md:grid-cols-2">
            @csrf
            @method('PUT')

            <x-input name="nombre" label="Nombre" :value="old('nombre', $producto->nombre)" required />
            <x-input name="marca" label="Marca" :value="old('marca', $producto->marca)" />
            <x-input name="precio_compra" label="Precio de compra" type="number" step="0.01" min="0" :value="old('precio_compra', $producto->precio_compra)" required />
            <x-input name="precio_base" label="Precio de venta" type="number" step="0.01" min="0" :value="old('precio_base', $producto->precio_base)" required />
            <x-input name="nueva_compra" label="Cantidad de nueva compra" type="number" step="1" min="0" :value="old('nueva_compra')" />
            <x-input name="stock_minimo" label="Cantidad mínima para alerta" type="number" step="1" min="0" :value="old('stock_minimo', $producto->stock_minimo ?? 0)" />
            <x-input name="fecha_caducidad_compra" label="Caducidad de la nueva compra" type="date" :value="old('fecha_caducidad_compra')" />
            <p class="text-xs text-slate-500 md:col-span-2">Si registras una compra, indica su fecha de caducidad. La cantidad se sumará al inventario disponible.</p>
            <div class="min-w-0 md:col-span-2"><label for="descripcion" class="mb-1.5 block text-sm font-medium text-slate-700">Descripción</label><textarea id="descripcion" name="descripcion" rows="3" class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm">{{ old('descripcion', $producto->descripcion) }}</textarea></div>


            <div>
                <label for="categoria_id" class="mb-1.5 block text-sm font-medium text-slate-700">Categoría</label>
                <select id="id_categoria" name="id_categoria" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-transparent focus:outline-none focus:ring-2 focus:ring-primary-500">
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria->id_categoria }}" @selected(old('id_categoria', $producto->id_categoria) == $categoria->id_categoria)>{{ $categoria->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="id_proveedor" class="mb-1.5 block text-sm font-medium text-slate-700">Proveedor</label>
                <select id="id_proveedor" name="id_proveedor" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-transparent focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <option value="">Sin proveedor</option>
                    @foreach ($proveedores as $proveedor)
                        <option value="{{ $proveedor->id_proveedor }}" @selected(old('id_proveedor', $producto->id_proveedor) == $proveedor->id_proveedor)>{{ $proveedor->razon_social }}</option>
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
                        @checked((bool) old('activo', $producto->activo))
                        class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                    Producto activo
                </label>
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end md:col-span-2">
                <x-button variant="secondary" href="{{ route('productos.index') }}">Cancelar</x-button>
                <x-button type="submit">Actualizar producto</x-button>
            </div>
        </form>
    </x-card>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-4 text-lg font-semibold text-slate-800">Historial de compras y lotes</h2>
        @if ($producto->lotes->isEmpty())
            <p class="text-sm text-slate-500">No hay lotes registrados para este producto.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="px-4 py-3">Tipo</th><th class="px-4 py-3">Fecha de compra</th><th class="px-4 py-3">Cantidad comprada</th><th class="px-4 py-3">Cantidad disponible</th><th class="px-4 py-3">Caducidad</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($producto->lotes as $lote)
                            <tr>
                                <td class="px-4 py-3">{{ $lote->tipo === 'compra' ? 'Compra' : 'Saldo inicial' }}</td>
                                <td class="px-4 py-3">{{ $lote->fecha_compra?->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">{{ $lote->tipo === 'compra' ? number_format((float) $lote->cantidad_ingresada, 0, ',', '.') : '—' }}</td>
                                <td class="px-4 py-3">{{ number_format((float) $lote->cantidad_disponible, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">{{ $lote->fecha_caducidad?->format('d/m/Y') ?? 'No registrada' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
