<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Permiso
{
    private const MODULOS_TIENDA_NUEVA = ['productos', 'categorias', 'proveedores', 'alertas_caducidad'];

    private const ACTION_PERMISSIONS = [
        'index' => 'ver',
        'show' => 'ver',
        'all' => 'ver',
        'archivo' => 'ver',
        'create' => 'crear',
        'store' => 'crear',
        'edit' => 'editar',
        'update' => 'editar',
        'destroy' => 'eliminar',
        'restablecerContrasena' => 'editar',
    ];

    public function handle(
        Request $request,
        Closure $next,
        string $modulo,
        ?string $accion = null
    ) {
        $metodo = $request->route()?->getActionMethod();

        $usuario = $request->user();

        $nombreRol = mb_strtolower(trim($usuario?->rol?->nombre_rol ?? ''));
        if ($nombreRol === 'administrador' || $usuario?->hasRole('administrador')) {
            return $next($request);
        }

        $usuarioTiendaNueva = $usuario?->can('acceder tienda_nueva') ?? false;
        $tiendaNueva = in_array($modulo, self::MODULOS_TIENDA_NUEVA, true)
            && $usuarioTiendaNueva;
        $puedeAccederModulo = $usuario?->can("acceder {$modulo}")
            || ($tiendaNueva && $metodo === 'index');
        abort_unless($puedeAccederModulo, 403);

        if (
            $modulo === 'usuarios' &&
            in_array($metodo, ['show', 'edit', 'update'], true)
        ) {
            $id = $request->route('usuario')
                ?? $request->route('id');

            if (is_object($id)) {
                $id = $id->getKey();
            }

            abort_unless(
                (string) $id ===
                    (string) $usuario?->getAuthIdentifier(),
                403
            );
        }

        $accion ??= self::ACTION_PERMISSIONS[$metodo] ?? null;

        abort_if($accion === null, 403);

        // Tienda nueva only opens the read-only listing pages. Every other
        // route and action continues to require its own module permission.
        $lecturaListadoTiendaNueva = $tiendaNueva
            && in_array($metodo, ['index'], true)
            && $accion === 'ver';

        abort_unless($lecturaListadoTiendaNueva || $usuario?->can("{$accion} {$modulo}"), 403);

        return $next($request);
    }
}
