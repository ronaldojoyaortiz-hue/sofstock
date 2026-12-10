@extends('layouts.app')

@section('title', 'Editar usuario')
@section('page-title', 'Editar usuario')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Editar usuario</h1>
        <p class="mt-1 text-sm text-slate-500">Actualiza los datos del usuario.</p>
    </div>

    <x-card class="w-full">
        <form action="{{ route('usuarios.update', $usuario->id) }}" method="POST" class="grid min-w-0 grid-cols-1 gap-4 sm:gap-5 md:grid-cols-2">
            @csrf
            @method('PUT')

            <x-input name="nombre" label="Nombre" :value="old('nombre', $usuario->nombre)" required />
            <x-input name="apellido" label="Apellido" :value="old('apellido', $usuario->apellido)" required />
            <x-input name="correo" label="Correo electrónico" type="email" :value="old('correo', $usuario->correo)" required />
            <x-input name="telefono" label="Teléfono" type="tel" :value="old('telefono', $usuario->telefono)" />
            <x-input name="direccion" label="Dirección" :value="old('direccion', $usuario->direccion)" />
            <div x-data="{ genero: @js(old('genero', $usuario->genero ?? '')) }" class="space-y-5">
                <div>
                    <label for="genero" class="mb-1.5 block text-sm font-medium text-slate-700">Género</label>
                    <select
                        id="genero"
                        name="genero"
                        x-model="genero"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm"
                    >
                        <option value="">Selecciona una opción</option>
                        @foreach ($generos as $genero)
                            <option value="{{ $genero }}" @selected(old('genero', $usuario->genero) === $genero)>{{ $genero }}</option>
                        @endforeach
                    </select>
                    @error('genero')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div x-show="genero === 'Otro'" x-cloak>
                    <label for="genero_detalle" class="mb-1.5 block text-sm font-medium text-slate-700">
                        ¿Cómo te identificas? (opcional)
                    </label>
                    <input
                        id="genero_detalle"
                        name="genero_detalle"
                        type="text"
                        value="{{ old('genero_detalle', $usuario->genero_detalle) }}"
                        maxlength="100"
                        placeholder="Escribe aquí si deseas especificarlo"
                        x-bind:disabled="genero !== 'Otro'"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-transparent focus:outline-none focus:ring-2 focus:ring-primary-500"
                    >
                    @error('genero_detalle')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <div>
                <label for="tipo_documento" class="mb-1.5 block text-sm font-medium text-slate-700">Tipo de documento</label>
                <select id="tipo_documento" name="tipo_documento" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm">
                    <option value="">Selecciona un tipo de documento</option>
                    @foreach ($tiposDocumento as $tipoDocumento)
                        <option value="{{ $tipoDocumento }}" @selected(old('tipo_documento', $usuario->tipo_documento) === $tipoDocumento)>{{ $tipoDocumento }}</option>
                    @endforeach
                </select>
                @error('tipo_documento')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <x-input name="documento" label="Número de documento" :value="old('documento', $usuario->documento)" />

            @if (auth()->user()?->esAdministrador() && !$usuario->esAdministrador())
                @php($rolesSeleccionados = array_map('strval', old('roles', array_merge([(string) $usuario->id_rol], array_map('strval', $rolesAdicionalesSeleccionados)))))
                <div class="relative min-w-0" x-data="{ open: false, selected: @js($rolesSeleccionados), primary: @js((string) old('id_rol', $usuario->id_rol)) }" @click.outside="open = false">
                    <input type="hidden" name="id_rol" value="{{ old('id_rol', $usuario->id_rol) }}" :value="primary" required>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Seleccionar roles</label>
                    <button type="button" @click="open = !open" :aria-expanded="open" class="flex w-full items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-left text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500">
                        <span x-text="selected.length ? selected.length + ' roles seleccionados' : 'Seleccionar roles'"></span>
                        <svg class="h-4 w-4 shrink-0 transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7" /></svg>
                    </button>
                    <div x-show="open" x-cloak class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white p-2 shadow-lg">
                        @foreach ($roles as $rol)
                            <label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <input x-model="selected" @change="$nextTick(() => { if ($event.target.checked) { if (!primary) primary = $event.target.value } else if (primary === $event.target.value) { primary = selected[0] || '' } })" type="checkbox" name="roles[]" value="{{ $rol->id_rol }}" @checked(in_array((string) $rol->id_rol, $rolesSeleccionados, true)) class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                <span>{{ $rol->nombre_rol }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('id_rol')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    @error('roles')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    @error('roles.*')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            @elseif ($usuario->esAdministrador())
                <input type="hidden" name="id_rol" value="{{ $usuario->id_rol }}">
                <p class="rounded-lg bg-slate-50 px-3.5 py-3 text-sm text-slate-600">El rol del administrador está protegido.</p>
            @else
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Rol asignado</label>
                    <p class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-700">{{ $usuario->rol?->nombre_rol }}</p>
                </div>
            @endif
            @if (auth()->user()?->esAdministrador())
                <div>
                    <label for="activo" class="mb-1.5 block text-sm font-medium text-slate-700">Estado de la cuenta</label>
                    <select id="activo" name="activo" required class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm">
                        <option value="1" @selected((string) old('activo', (int) $usuario->activo) === '1')>Activo</option>
                        <option value="0" @selected((string) old('activo', (int) $usuario->activo) === '0')>Inactivo</option>
                    </select>
                    @error('activo')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    @if ((int) auth()->id() === (int) $usuario->id)
                        <p class="mt-1.5 text-xs text-slate-500">Para desactivar tu propia cuenta, usa la opción “Mi cuenta”.</p>
                    @endif
                </div>
            @endif

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end md:col-span-2">
                <x-button variant="secondary" href="{{ route('usuarios.index') }}">Volver a usuarios</x-button>
                <x-button type="submit">Guardar cambios</x-button>
            </div>
        </form>
    </x-card>
@endsection
