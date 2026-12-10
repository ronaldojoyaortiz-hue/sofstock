<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BusquedaController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $query = trim($validated['q'] ?? '');
        $results = collect();
        $usuario = $request->user();

        if ($query !== '') {
            $terminoNormalizado = Str::lower(Str::ascii($query));
            $modulos = [
                ['alias' => ['inicio', 'dashboard', 'panel', 'principal'], 'permiso' => 'acceder dashboard', 'tipo' => 'Módulo', 'titulo' => 'Inicio', 'detalle' => 'Abrir el panel principal', 'ruta' => 'dashboard.index'],
                ['alias' => ['usuario', 'usuarios'], 'permiso' => 'acceder usuarios', 'tipo' => 'Módulo', 'titulo' => 'Usuarios', 'detalle' => 'Abrir el módulo de usuarios', 'ruta' => 'usuarios.index'],
                ['alias' => ['producto', 'productos', 'inventario'], 'permiso' => 'acceder productos', 'tipo' => 'Módulo', 'titulo' => 'Productos', 'detalle' => 'Abrir el módulo de productos', 'ruta' => 'productos.index'],
                ['alias' => ['proveedor', 'proveedores'], 'permiso' => 'acceder proveedores', 'tipo' => 'Módulo', 'titulo' => 'Proveedores', 'detalle' => 'Abrir el módulo de proveedores', 'ruta' => 'proveedores.index'],
                ['alias' => ['categoria', 'categorias'], 'permiso' => 'acceder categorias', 'tipo' => 'Módulo', 'titulo' => 'Categorías', 'detalle' => 'Abrir el módulo de categorías', 'ruta' => 'categorias.index'],
                ['alias' => ['factura', 'facturas', 'venta', 'ventas'], 'permiso' => 'acceder facturas', 'tipo' => 'Módulo', 'titulo' => 'Facturas', 'detalle' => 'Abrir el módulo de facturas y ventas', 'ruta' => 'facturas.index'],
                ['alias' => ['detalle factura', 'detallefactura', 'detalles factura', 'detalles de factura', 'detalle facturas'], 'permiso' => 'acceder detallefacturas', 'tipo' => 'Módulo', 'titulo' => 'Detalles de factura', 'detalle' => 'Crear, editar o eliminar detalles de facturas', 'ruta' => 'detallefacturas.index'],
                ['alias' => ['reporte', 'reportes', 'ganancia', 'perdida'], 'permiso' => 'acceder reportes', 'tipo' => 'Módulo', 'titulo' => 'Reportes', 'detalle' => 'Abrir el módulo de reportes', 'ruta' => 'reports.index'],
                ['alias' => ['caducidad', 'caducidades', 'vencimiento', 'vencimientos', 'vencido', 'vencidos'], 'permiso' => 'acceder alertas_caducidad', 'tipo' => 'Módulo', 'titulo' => 'Caducidad', 'detalle' => 'Ver productos vencidos y próximos a vencer', 'ruta' => 'alertas.caducidad.index'],
                ['alias' => ['configuracion', 'ajuste', 'ajustes', 'idioma', 'letra', 'fuente', 'apariencia', 'oscuro', 'claro', 'moneda', 'empresa'], 'permiso' => 'acceder settings', 'tipo' => 'Módulo', 'titulo' => 'Configuración', 'detalle' => 'Idioma, tamaño de letra, apariencia, moneda y nombre', 'ruta' => 'settings.index'],
                ['alias' => ['inmueble', 'inmuebles'], 'permiso' => 'acceder inmuebles', 'tipo' => 'Módulo', 'titulo' => 'Inmuebles', 'detalle' => 'Abrir el módulo de inmuebles', 'ruta' => 'inmuebles.index'],
                ['alias' => ['contrato', 'contratos'], 'permiso' => 'acceder contratos', 'tipo' => 'Módulo', 'titulo' => 'Contratos', 'detalle' => 'Abrir el módulo de contratos', 'ruta' => 'contratos.index'],
                ['alias' => ['rol', 'roles', 'permiso', 'permisos', 'seguridad'], 'adminOnly' => true, 'tipo' => 'Módulo', 'titulo' => 'Permisos y roles', 'detalle' => 'Abrir la gestión de permisos', 'ruta' => 'seguridad.permisos.index'],
                ['alias' => ['perfil', 'perfiles', 'roles'], 'permiso' => 'acceder roles', 'tipo' => 'Módulo', 'titulo' => 'Perfiles y roles', 'detalle' => 'Abrir el módulo de perfiles y roles', 'ruta' => 'roles.index'],
                ['alias' => ['auditoria', 'auditorias', 'actividad'], 'permiso' => 'acceder auditorias', 'tipo' => 'Módulo', 'titulo' => 'Auditorías', 'detalle' => 'Abrir el módulo de auditorías', 'ruta' => 'auditorias.index'],
                ['alias' => ['acta', 'actas', 'documento', 'documentos'], 'permiso' => 'acceder actas', 'tipo' => 'Módulo', 'titulo' => 'Actas', 'detalle' => 'Abrir el módulo de actas', 'ruta' => 'actas.index'],
                ['alias' => ['notificacion', 'notificaciones', 'aviso', 'avisos', 'mensajes'], 'permiso' => 'acceder notificaciones', 'tipo' => 'Módulo', 'titulo' => 'Notificaciones', 'detalle' => 'Abrir el módulo de notificaciones', 'ruta' => 'notificaciones.index'],
                ['alias' => ['consulta', 'consultas', 'consulta general'], 'permiso' => null, 'tipo' => 'Módulo', 'titulo' => 'Consultas', 'detalle' => 'Consultar información por módulo', 'ruta' => 'consultas.index'],
            ];
            $busquedaDetalleFactura = collect(['detalle factura', 'detalles de factura', 'detallefactura', 'detallefacturas'])
                ->contains(fn (string $alias) => Str::contains($terminoNormalizado, $alias));

            foreach ($modulos as $modulo) {
                $coincide = collect($modulo['alias'])
                    ->map(fn (string $alias) => Str::ascii(Str::lower($alias)))
                    ->contains(fn (string $alias) =>
                        Str::contains($terminoNormalizado, $alias)
                        || Str::contains($alias, $terminoNormalizado)
                    );
                if ($busquedaDetalleFactura && $modulo['ruta'] === 'facturas.index') {
                    $coincide = false;
                }
                $esAdministrador = $usuario->esAdministrador();
                if (($modulo['alias'][0] ?? '') === 'consulta') {
                    $modulosConsulta = ['productos', 'categorias', 'facturas', 'reportes', 'proveedores', 'usuarios', 'inmuebles', 'contratos', 'auditorias', 'actas'];
                    $tieneAcceso = $esAdministrador || collect($modulosConsulta)->contains(fn (string $nombreModulo) =>
                        $usuario->can("acceder {$nombreModulo}")
                        && $usuario->can("ver {$nombreModulo}")
                        && $usuario->can("consultar {$nombreModulo}")
                    );
                } elseif (($modulo['adminOnly'] ?? false)) {
                    $tieneAcceso = $esAdministrador;
                } elseif (($modulo['permiso'] ?? null) === null) {
                    $tieneAcceso = false;
                } else {
                    $modulosTiendaNueva = ['productos', 'categorias', 'proveedores', 'alertas_caducidad'];
                    $esModuloTiendaNueva = in_array(Str::after($modulo['permiso'], 'acceder '), $modulosTiendaNueva, true);
                    $tieneAcceso = $esAdministrador || (
                        $esModuloTiendaNueva && $usuario->can('acceder tienda_nueva')
                    ) || (
                        $usuario->can($modulo['permiso'])
                        && $usuario->can('ver ' . Str::after($modulo['permiso'], 'acceder '))
                    );
                }

                if ($coincide && $tieneAcceso && \Illuminate\Support\Facades\Route::has($modulo['ruta'])) {
                    $results->push($this->resultado($modulo['tipo'], $modulo['titulo'], $modulo['detalle'], route($modulo['ruta'])));
                }
            }
        }

        return view('buscar.index', compact('query', 'results'));
    }

    private function resultado(string $tipo, string $titulo, ?string $detalle, string $url): object
    {
        return (object) compact('tipo', 'titulo', 'detalle', 'url');
    }
}
