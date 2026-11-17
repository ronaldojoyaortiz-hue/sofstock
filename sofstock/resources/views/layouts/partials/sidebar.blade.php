{{--
    Sidebar principal.
    Usa la variable de ruta actual (Route::currentRouteName() o request()->routeIs())
    para resaltar el enlace activo.
--}}
<aside
    x-cloak
    :class="sidebarOpen ? 'translate-x-0' : (sidebarVisible ? '-translate-x-full lg:translate-x-0' : '-translate-x-full')"
    class="fixed inset-y-16 left-0 z-40 w-64 bg-slate-900 text-slate-300 transform transition-transform duration-200 ease-in-out"
    aria-label="MenÃº principal"
>
    <div class="h-full flex flex-col">

        {{-- NavegaciÃ³n --}}
        <nav class="flex-1 overflow-y-auto px-3 py-6 space-y-1" aria-label="NavegaciÃ³n lateral">

            @php
                $gruposMenu = [
                    'General' => [
                        ['label' => 'Inicio', 'route' => 'dashboard.index', 'icon' => 'home', 'module' => 'dashboard'],
                    ],
                    'Inventario' => [
                        ['label' => 'Productos', 'route' => 'productos.index', 'icon' => 'box', 'module' => 'productos'],
                        ['label' => 'Categorías', 'route' => 'categorias.index', 'icon' => 'tag', 'module' => 'categorias'],
                        ['label' => 'Proveedores', 'route' => 'proveedores.index', 'icon' => 'users', 'module' => 'proveedores'],
                        ['label' => 'Reportes', 'route' => 'reports.index', 'icon' => 'chart', 'module' => 'reportes'],
                    ],
                    'Facturación' => [
                        ['label' => 'Facturas', 'route' => 'facturas.index', 'icon' => 'chart', 'module' => 'facturas'],
                    ],
                    'Administración' => [
                        ['label' => 'Usuarios', 'route' => 'usuarios.index', 'icon' => 'users', 'module' => 'usuarios'],
                        ['label' => 'Perfiles/Roles', 'route' => 'roles.index', 'icon' => 'shield', 'module' => 'roles'],
                        ['label' => 'Gestionar permisos', 'route' => 'seguridad.permisos.index', 'icon' => 'shield', 'module' => 'seguridad', 'adminOnly' => true],
                        ['label' => 'Auditorías', 'route' => 'auditorias.index', 'icon' => 'history', 'module' => 'auditorias'],
                    ],
                    'Inmobiliario' => [
                        ['label' => 'Inmuebles', 'route' => 'inmuebles.index', 'icon' => 'home', 'module' => 'inmuebles'],
                        ['label' => 'Contratos', 'route' => 'contratos.index', 'icon' => 'history', 'module' => 'contratos'],
                    ],
                    'Documentos' => [
                        ['label' => 'Actas', 'route' => 'actas.index', 'icon' => 'history', 'module' => 'actas'],
                    ],
                ];
                $usuarioActual = auth()->user();
                $esAdministrador = $usuarioActual?->esAdministrador() ?? false;
            @endphp

            @foreach ($gruposMenu as $nombreGrupo => $linksGrupo)
                @php
                    $linksVisibles = collect($linksGrupo)->filter(function (array $link) use ($esAdministrador, $usuarioActual): bool {
                        $tienePermisoModulo = $esAdministrador || (
                            $usuarioActual?->can('acceder ' . $link['module'])
                            && $usuarioActual?->can('ver ' . $link['module'])
                        );
                        return ($link['adminOnly'] ?? false) ? $esAdministrador : $tienePermisoModulo;
                    });
                @endphp
                @continue($linksVisibles->isEmpty())
                @if ($nombreGrupo !== 'General')
                    <p class="px-3 pt-5 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $nombreGrupo }}</p>
                @endif
                @foreach ($linksVisibles as $link)
                    @php $active = Route::has($link['route']) && request()->routeIs(explode('.', $link['route'])[0] . '.*'); @endphp
                    <a href="{{ Route::has($link['route']) ? route($link['route']) : '#' }}" @if($active) aria-current="page" @endif class="group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors {{ $active ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="h-5 w-5 flex-shrink-0" aria-hidden="true">@include('layouts.partials.icons', ['icon' => $link['icon']])</span>
                        <span>{{ $link['label'] }}</span>
                    </a>
                @endforeach
            @endforeach

            @php
                $modulosConsulta = ['productos', 'categorias', 'facturas', 'reportes', 'proveedores', 'usuarios', 'inmuebles', 'contratos', 'auditorias', 'actas'];
                $puedeConsultar = $esAdministrador || collect($modulosConsulta)->contains(
                    fn (string $modulo) => $usuarioActual?->can('acceder ' . $modulo)
                        && $usuarioActual?->can('ver ' . $modulo)
                        && $usuarioActual?->can('consultar ' . $modulo)
                );
                $consultasActivo = request()->routeIs('consultas.*');
            @endphp
            @if ($puedeConsultar && Route::has('consultas.index'))
                <a
                    href="{{ route('consultas.index') }}"
                    @if($consultasActivo) aria-current="page" @endif
                    class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                        {{ $consultasActivo
                            ? 'bg-primary-600 text-white shadow-sm'
                            : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <span class="w-5 h-5 flex-shrink-0" aria-hidden="true">
                        @include('layouts.partials.icons', ['icon' => 'search'])
                    </span>
                    <span>Consultas</span>
                </a>
            @endif
        </nav>

        {{-- Cerrar sesión --}}
        <div class="px-3 py-4 border-t border-slate-800">
            <form method="POST" action="{{ Route::has('logout') ? route('logout') : '#' }}">
                @csrf
                <button
                    type="submit"
                    class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:bg-slate-800 hover:text-white transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500"
                    aria-label="Cerrar sesión"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Cerrar sesión
                </button>
            </form>
        </div>
    </div>
</aside>
