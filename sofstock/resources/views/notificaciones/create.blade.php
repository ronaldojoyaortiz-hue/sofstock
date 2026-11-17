@extends('layouts.app')

@section('title', 'Redactar notificación')
@section('page-title', 'Redactar notificación')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Crear notificación</h1>
        <p class="mt-1 text-sm text-slate-500">Elige uno o varios roles para enviar el aviso a todos sus usuarios activos.</p>
    </div>

    <x-card class="w-full">
        <form method="POST" action="{{ route('notificaciones.store') }}" class="space-y-6">
            @csrf

            <div>
                <label for="titulo" class="mb-1 block text-sm font-medium text-slate-700">Título</label>
                <input id="titulo" name="titulo" type="text" maxlength="150" required value="{{ old('titulo') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-200">
                @error('titulo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="mensaje" class="mb-1 block text-sm font-medium text-slate-700">Mensaje</label>
                <textarea id="mensaje" name="mensaje" rows="5" maxlength="10000" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-200">{{ old('mensaje') }}</textarea>
                @error('mensaje') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="fecha_evento" class="mb-1 block text-sm font-medium text-slate-700">Fecha y hora del evento <span class="font-normal text-slate-400">(opcional)</span></label>
                <input id="fecha_evento" name="fecha_evento" type="datetime-local" value="{{ old('fecha_evento') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-200">
                @error('fecha_evento') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="lugar" class="mb-1 block text-sm font-medium text-slate-700">Lugar <span class="font-normal text-slate-400">(opcional)</span></label>
                <input id="lugar" name="lugar" type="text" maxlength="200" value="{{ old('lugar') }}" placeholder="Ej. Sala de juntas principal" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-200">
                @error('lugar') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <fieldset class="rounded-lg border border-slate-200 p-4">
                <legend class="px-1 text-sm font-semibold text-slate-700">Destinatarios por rol</legend>
                <p class="mb-3 text-sm text-slate-500">Selecciona uno o varios roles. El aviso se enviara a todos sus usuarios activos.</p>
                @error('roles') <p class="mb-2 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('roles.*') <p class="mb-2 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('destinatarios') <p class="mb-2 text-sm text-red-600">{{ $message }}</p> @enderror

                <div id="roles-picker" class="relative">
                    <button id="roles-picker-toggle" type="button" aria-expanded="false" class="flex w-full items-center justify-between rounded-lg border border-slate-300 px-3 py-2.5 text-left text-sm text-slate-700 hover:border-primary-400">
                        <span>Seleccionar roles (<span id="roles-selected-count">0</span>)</span>
                        <span aria-hidden="true">+</span>
                    </button>
                    <div id="roles-picker-options" hidden class="mt-2 rounded-lg border border-slate-200 bg-white p-2 shadow-lg">
                        <div class="mb-2 flex justify-end">
                            <button id="roles-select-all" type="button" class="text-xs font-medium text-primary-700 hover:text-primary-900">Seleccionar todos</button>
                        </div>
                        <div class="max-h-64 space-y-1 overflow-y-auto">
                            @forelse ($roles as $rol)
                                <label @class([
                                    'flex items-start gap-3 rounded-md px-3 py-2 text-sm',
                                    'cursor-pointer text-slate-700 hover:bg-primary-50' => $rol->usuarios_activos_count > 0,
                                    'cursor-not-allowed text-slate-400' => $rol->usuarios_activos_count === 0,
                                ])>
                                    <input type="checkbox" name="roles[]" value="{{ $rol->id_rol }}" data-role-checkbox data-role-name="{{ $rol->nombre_rol }}" @disabled($rol->usuarios_activos_count === 0) @checked(in_array((string) $rol->id_rol, old('roles', []), true)) class="mt-0.5 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                    <span class="min-w-0">
                                        <span class="block font-medium">{{ $rol->nombre_rol }}</span>
                                        <span class="mt-1 block text-xs text-slate-500">
                                            @if ($rol->usuarios_activos_count > 0)
                                                {{ $rol->usuarios_activos_count }} usuarios activos recibiran la notificacion
                                            @else
                                                Sin usuarios activos
                                            @endif
                                        </span>
                                    </span>
                                </label>
                            @empty
                                <p class="px-3 py-2 text-sm text-slate-500">No hay roles registrados.</p>
                            @endforelse
                        </div>
                        <div class="mt-2 flex justify-end border-t border-slate-200 pt-2">
                            <button id="roles-picker-done" type="button" class="text-xs font-medium text-primary-700 hover:text-primary-900">Listo</button>
                        </div>
                    </div>
                </div>
                <div id="roles-selected-list" class="mt-3 flex flex-wrap gap-2" aria-live="polite"></div>
            </fieldset>

            <div class="flex flex-wrap gap-3">
                <x-button type="submit">Crear notificación</x-button>
                <a href="{{ route('notificaciones.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Volver a notificaciones
                </a>
            </div>
        </form>
    </x-card>
@endsection

@push('scripts')
    <script>
        (() => {
            const picker = document.getElementById('roles-picker');
            const toggle = document.getElementById('roles-picker-toggle');
            const options = document.getElementById('roles-picker-options');
            const done = document.getElementById('roles-picker-done');
            const selectAll = document.getElementById('roles-select-all');
            const count = document.getElementById('roles-selected-count');
            const selectedList = document.getElementById('roles-selected-list');
            const roles = [...document.querySelectorAll('[data-role-checkbox]')];

            if (!picker || !toggle || !options || !count || !selectedList) return;

            const closePicker = () => {
                options.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');
            };

            const updateSelection = () => {
                const selected = roles.filter((role) => role.checked && !role.disabled);
                count.textContent = String(selected.length);
                selectedList.replaceChildren();

                selected.forEach((role) => {
                    const chip = document.createElement('span');
                    chip.className = 'inline-flex items-center gap-2 rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-800';

                    const name = document.createElement('span');
                    name.textContent = role.dataset.roleName;

                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'font-bold';
                    remove.textContent = 'x';
                    remove.setAttribute('aria-label', `Quitar rol ${role.dataset.roleName}`);
                    remove.addEventListener('click', () => {
                        role.checked = false;
                        updateSelection();
                    });

                    chip.append(name, remove);
                    selectedList.append(chip);
                });
            };

            toggle.addEventListener('click', () => {
                options.hidden = !options.hidden;
                toggle.setAttribute('aria-expanded', String(!options.hidden));
            });
            done?.addEventListener('click', closePicker);
            selectAll?.addEventListener('click', () => {
                roles.forEach((role) => { if (!role.disabled) role.checked = true; });
                updateSelection();
            });
            roles.forEach((role) => role.addEventListener('change', updateSelection));
            document.addEventListener('click', (event) => {
                if (!picker.contains(event.target)) closePicker();
            });
            updateSelection();
        })();
    </script>
@endpush
