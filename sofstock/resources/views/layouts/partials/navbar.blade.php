<header class="fixed inset-x-0 top-0 z-[99999] border-b border-slate-700 bg-slate-800 text-white shadow-sm">
    <div class="flex min-h-16 flex-nowrap items-center justify-between gap-2 px-3 sm:gap-4">

        <div class="-ml-3 flex h-16 w-[266px] shrink-0 items-center gap-2 bg-slate-900 px-3">
            <button
                @click="window.matchMedia('(min-width: 1024px)').matches ? toggleSidebar() : sidebarOpen = !sidebarOpen"
                type="button"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-300 hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500"
                :aria-label="window.matchMedia('(min-width: 1024px)').matches ? (sidebarVisible ? 'Ocultar menú lateral' : 'Mostrar menú lateral') : (sidebarOpen ? 'Cerrar menú lateral' : 'Abrir menú lateral')"
                :aria-expanded="(window.matchMedia('(min-width: 1024px)').matches ? sidebarVisible : sidebarOpen).toString()"
                title="Mostrar u ocultar menú"
            >
                <span class="block h-6 w-6" aria-hidden="true">@include('layouts.partials.icons', ['icon' => 'menu'])</span>
            </button>
            <img src="{{ asset('images/sofstock-logo.png') }}" alt="Logo de SofStock" class="h-10 w-10 shrink-0 rounded-full object-cover">
            <span class="shrink-0 text-sm font-semibold tracking-tight text-white sm:text-base">{{ $nombreSistema ?? config('app.name', 'SofStock') }}</span>
        </div>

        <h1 class="min-w-0 flex-1 truncate text-base font-semibold leading-tight text-white sm:text-xl sm:leading-tight">
            @yield('page-title', 'Inicio')
        </h1>

        <div class="flex shrink-0 items-center gap-1 sm:gap-3">

            <button
                type="button"
                onclick="setSofstockTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark')"
                class="rounded-lg p-2 text-slate-300 hover:bg-slate-700 hover:text-white focus:outline-none focus:ring-2 focus:ring-primary-500"
                aria-label="Cambiar modo claro u oscuro"
                title="Cambiar modo claro u oscuro"
            >
                <span class="block h-5 w-5" aria-hidden="true">◐</span>
            </button>

            {{-- Buscador --}}
            <form method="GET" action="{{ route('search.index') }}" class="relative flex min-w-0" role="search">
                <label for="global-search" class="sr-only">Buscar</label>
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 w-4 h-4 pointer-events-none">
                    @include('layouts.partials.icons', ['icon' => 'search'])
                </span>
                <input
                    id="global-search"
                    type="search"
                    name="q"
                    value="{{ request()->routeIs('search.index') ? request('q') : '' }}"
                    placeholder="Buscar..."
                    class="w-20 sm:w-36 lg:w-56 pl-8 sm:pl-9 pr-2 sm:pr-3 py-2 text-sm rounded-lg border border-slate-600 bg-slate-900 text-white placeholder-slate-400 focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition"
                >
                <button type="submit" class="ml-1 sm:ml-2 inline-flex h-10 w-10 items-center justify-center rounded-lg bg-primary-600 text-white hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2" aria-label="Buscar" title="Buscar">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" stroke-width="2"></circle>
                        <path d="m20 20-4-4" stroke-width="2" stroke-linecap="round"></path>
                    </svg>
                </button>
            </form>

            {{-- Notificaciones --}}
            @can('acceder notificaciones')
            <div x-data="{ open: false }" class="relative">
                <button
                    @click="open = !open"
                    @click.outside="open = false"
                    type="button"
                    class="relative p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500"
                    aria-label="Ver notificaciones"
                >
                    <span class="w-5 h-5 block">@include('layouts.partials.icons', ['icon' => 'bell'])</span>
                    @if ($noLeidas > 0)
                        <span class="absolute -top-1 -right-1 min-w-5 h-5 rounded-full bg-red-500 px-1 text-center text-xs leading-5 text-white ring-2 ring-white">
                            {{ $noLeidas > 99 ? '99+' : $noLeidas }}
                        </span>
                    @endif
                </button>

                <div
                    x-show="open"
                    x-cloak
                    x-transition
                    class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-lg border border-slate-100 overflow-hidden"
                >
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                        <span class="font-semibold text-sm text-slate-700">Notificaciones</span>
                        @if ($noLeidas > 0)
                            <form method="POST" action="{{ route('notificaciones.leidas-todas') }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-xs font-semibold text-primary-700 hover:text-primary-900 focus:outline-none focus:underline">
                                    Marcar todo como leído
                                </button>
                            </form>
                        @endif
                    </div>

                    @php
                        $usuarioActual = auth()->user();
                        $esAdministrador = $usuarioActual->hasRole('administrador')
                            || mb_strtolower(trim($usuarioActual->rol?->nombre_rol ?? '')) === 'administrador';
                        $puedeCrearNotificaciones = $esAdministrador || $usuarioActual->can('crear notificaciones');
                        $puedeEliminarNotificaciones = $esAdministrador || $usuarioActual->can('eliminar notificaciones');
                    @endphp

                    <ul class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                        @forelse ($notificacionesNavbar as $notification)
                            <li x-data="{ expanded: false }" class="px-4 py-3 text-sm hover:bg-slate-50">
                                <div>
                                    <p class="font-medium text-slate-700">{{ $notification->titulo }}</p>
                                    <p class="mt-1 text-slate-600" :class="expanded ? 'whitespace-pre-line' : 'line-clamp-2'">{{ $notification->mensaje }}</p>
                                    @if ($notification->tipo === \App\Models\Notificacion::TIPO_SOLICITUD_REGISTRO && $esAdministrador)
                                        <a href="{{ route('registration-requests.index') }}" class="mt-2 inline-flex text-xs font-semibold text-primary-700 hover:text-primary-900">Revisar solicitudes</a>
                                    @endif
                                    <button type="button" @click="expanded = !expanded" class="mt-1 text-xs font-medium text-primary-700 hover:text-primary-900" x-text="expanded ? 'Ver menos' : 'Leer completa'">Leer completa</button>
                                    @if ($notification->fecha_evento)
                                        <p class="mt-2 text-xs text-slate-500">Fecha del evento: {{ $notification->fecha_evento->format('d/m/Y H:i') }}</p>
                                    @endif
                                    @if ($notification->lugar)
                                        <p class="mt-1 text-xs text-slate-500">Lugar: {{ $notification->lugar }}</p>
                                    @endif
                                    @if ($notification->producto)
                                        <p class="mt-1 text-xs text-slate-500">Producto: {{ $notification->producto->nombre }}</p>
                                    @endif
                                    <p class="mt-2 text-xs text-slate-400">
                                        Enviada por {{ $notification->emisor ? trim($notification->emisor->nombre . ' ' . $notification->emisor->apellido) : 'el sistema' }}
                                        · {{ $notification->created_at?->diffForHumans() }}
                                    </p>
                                    <div class="mt-2 flex items-center gap-3">
                                        @if (!$notification->pivot->leida_at)
                                            <form method="POST" action="{{ route('notificaciones.leida', $notification) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-xs font-medium text-primary-700 hover:text-primary-900">Marcar como leída</button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">Leída</span>
                                        @endif
                                        @if ($puedeEliminarNotificaciones)
                                            <form method="POST" action="{{ route('notificaciones.destroy', $notification) }}" onsubmit="return confirm('¿Eliminar esta notificación solo de tu cuenta?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-medium text-red-600 hover:text-red-800">Eliminar</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @empty
                            <li class="px-4 py-6 text-sm text-slate-400 text-center">
                                No hay notificaciones.
                            </li>
                        @endforelse
                    </ul>

                    @if ($puedeCrearNotificaciones)
                        <div class="border-t border-slate-100 p-3">
                            <a
                                href="{{ route('notificaciones.create') }}"
                                class="block rounded-lg bg-primary-600 px-3 py-2 text-center text-sm font-medium text-white hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2"
                            >
                                Crear notificación
                            </a>
                        </div>
                    @endif
                </div>
            </div>
            @endcan

            {{-- Menú de usuario --}}
            <div x-data="{ open: false }" class="relative">
                <button
                    @click="open = !open"
                    @click.outside="open = false"
                    type="button"
                    class="flex items-center gap-2 pl-1 pr-2 py-1 rounded-lg hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-primary-500"
                    aria-haspopup="true"
                    :aria-expanded="open.toString()"
                >
                    <img
                        class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200"
                        src="{{ auth()->user()?->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode(auth()->user()?->nombre ?? 'Usuario') }}"
                        alt="Avatar del usuario"
                    >

                    {{-- Mostrar el rol en lugar del nombre --}}
                    <span class="hidden sm:block text-sm font-medium text-slate-700">
                        {{ auth()->user()?->rol?->nombre_rol ?? 'Sin rol asignado' }}
                    </span>

                    <span class="w-4 h-4 text-slate-400 hidden sm:block">
                        @include('layouts.partials.icons', ['icon' => 'chevron-down'])
                    </span>
                </button>

                <div
                    x-show="open"
                    x-cloak
                    x-transition
                    class="absolute right-0 mt-2 w-52 bg-white rounded-xl shadow-lg border border-slate-100 overflow-hidden py-1"
                >
                    @can('acceder settings')
                        <a
                            href="{{ Route::has('settings.index') ? route('settings.index') : '#' }}"
                            class="block px-4 py-2 text-sm text-slate-600 hover:bg-slate-50"
                        >
                            Configuración
                        </a>
                    @endcan

                    <hr class="my-1 border-slate-100">

                    <form method="POST" action="{{ Route::has('logout') ? route('logout') : '#' }}">
                        @csrf
                        <button
                            type="submit"
                            class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50"
                        >
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</header>
