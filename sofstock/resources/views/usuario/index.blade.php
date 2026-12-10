@extends('layouts.app')

@section('title', 'Usuarios')
@section('page-title', 'Usuarios')

@section('content')
    <div class="mb-6 flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Usuarios</h1>
            <p class="mt-1 text-sm text-slate-500">Gestiona los usuarios de tu sistema.</p>
        </div>
        <a href="{{ route('usuarios.create') }}" class="inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
            Nuevo usuario
        </a>
    </div>

    @if ($puedeFiltrar)
        <x-list-filters :action="route('usuarios.index')" :filters="$filtros" :has-filters="$hayFiltros" :result-count="$usuarios->total()" search-placeholder="Buscar usuarios...">
            <select name="buscar_por" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                @foreach (['todos' => 'Todos los campos', 'id' => 'ID', 'nombre' => 'Nombre', 'apellido' => 'Apellido', 'correo' => 'Correo', 'documento' => 'Documento'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filtros['buscar_por'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="rol" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Todos los roles</option>
                @foreach ($roles as $rol)
                    <option value="{{ $rol->id_rol }}" @selected(($filtros['rol'] ?? '') == $rol->id_rol)>{{ $rol->nombre_rol }}</option>
                @endforeach
            </select>
            <select name="estado" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Todos los estados</option>
                <option value="activo" @selected(($filtros['estado'] ?? '') === 'activo')>Activo</option>
                <option value="inactivo" @selected(($filtros['estado'] ?? '') === 'inactivo')>Inactivo</option>
            </select>
        </x-list-filters>
    @endif

    <x-card>


        @if ($usuarios->isEmpty() && ! $puedeFiltrar)
            <div class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-500">
                {{ $hayFiltros ? 'No se encontraron usuarios con esos filtros.' : 'No hay usuarios registrados aún.' }}
            </div>
        @else
            <div class="overflow-x-auto">
                <table data-datatable data-ajax-url="{{ route('usuarios.index') }}"
                    class="min-w-full divide-y divide-slate-200"

                >
                    <thead class="bg-slate-100">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">ID</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Nombre</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Correo</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Rol</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Estado</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-slate-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200">
                        @foreach ($usuarios as $usuario)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap font-mono text-sm text-slate-600">{{ $usuario->id }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $usuario->nombre }} {{ $usuario->apellido }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $usuario->correo }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse ($usuario->roles as $rolAsignado)
                                            <span class="rounded-full bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700">{{ $rolAsignado->name }}</span>
                                        @empty
                                            <span class="text-sm text-slate-600">{{ $usuario->rol?->nombre_rol ?? 'Sin rol asignado' }}</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="rounded-full px-2 py-1 text-xs font-medium {{ $usuario->activo ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $usuario->activo ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="flex justify-end gap-3">
                                        <a href="{{ route('usuarios.show', $usuario->id) }}"
                                           class="rounded-md p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                                           title="Ver usuario"
                                           aria-label="Ver usuario">
                                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                        </a>
                                        <a href="{{ route('usuarios.edit', $usuario->id) }}"
                                           class="rounded-md p-2 text-blue-600 hover:bg-blue-50 hover:text-blue-900"
                                           title="Editar usuario"
                                           aria-label="Editar usuario">
                                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </a>
                                        <form action="{{ route('usuarios.destroy', $usuario->id) }}"
                                              method="POST"
                                              onsubmit="return confirm('¿Deseas eliminar este usuario?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-md p-2 text-red-600 hover:bg-red-50 hover:text-red-900"
                                                    title="Eliminar usuario"
                                                    aria-label="Eliminar usuario">
                                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 01-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        @endif
    </x-card>
@endsection
