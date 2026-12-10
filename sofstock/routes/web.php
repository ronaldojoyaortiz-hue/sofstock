<?php

use App\Http\Controllers\ActaController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusquedaController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\ConsultasController;
use App\Http\Controllers\AlertaCaducidadController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DetalleFacturaController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\InitialAdminController;
use App\Http\Controllers\InmobiliarioController;
use App\Http\Controllers\InventarioArrendamientoController;
use App\Http\Controllers\MiInventarioController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\SeguridadPermisosController;
use App\Http\Controllers\SolicitudRegistroController;
use App\Http\Controllers\UsuarioController;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\ExigirPreguntaSeguridad;
use Illuminate\Support\Facades\Route;

Route::get('/configuracion-inicial/administrador', [InitialAdminController::class, 'create'])->name('initial-admin.create');
Route::post('/configuracion-inicial/administrador', [InitialAdminController::class, 'store'])->name('initial-admin.store');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.authenticate');
Route::get('/registro', [AuthController::class, 'showRegistration'])->name('register');
Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
Route::get('/recuperar-contrasena', [AuthController::class, 'showForgotPassword'])->name('password.forgot');
Route::post('/recuperar-contrasena/pregunta', [AuthController::class, 'findRecoveryQuestion'])->name('password.recovery.question');
Route::post('/recuperar-contrasena/restablecer', [AuthController::class, 'resetPasswordWithSecurityQuestion'])->name('password.recovery.reset');
Route::post('/recuperar-contrasena/guardar-respuesta', [AuthController::class, 'saveRecoveryAnswerAgain'])->name('password.recovery.save-answer');
Route::redirect('/', '/login')->name('home');
Route::middleware([
    'auth',
    EnsureAccountActive::class,
    ExigirPreguntaSeguridad::class,
])->group(function () {
    Route::get('/solicitudes-registro', [SolicitudRegistroController::class, 'index'])->name('registration-requests.index');
    Route::post('/solicitudes-registro/{usuario}/aprobar', [SolicitudRegistroController::class, 'approve'])->whereNumber('usuario')->name('registration-requests.approve');
    Route::post('/solicitudes-registro/{usuario}/rechazar', [SolicitudRegistroController::class, 'reject'])->whereNumber('usuario')->name('registration-requests.reject');
    Route::get('/configurar-pregunta-seguridad', [AuthController::class, 'showSecurityQuestionSetup'])->name('security-question.setup');
    Route::post('/configurar-pregunta-seguridad', [AuthController::class, 'saveSecurityQuestion'])->name('security-question.save');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/mi-cuenta', [UsuarioController::class, 'account'])->name('account.show');
    Route::post('/mi-cuenta/desactivar', [UsuarioController::class, 'deactivateOwnAccount'])->name('account.deactivate');
    Route::get('/cambiar-contrasena', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::get('/buscar', [BusquedaController::class, 'index'])->name('search.index');
    Route::get('/notificaciones', [NotificacionController::class, 'index'])->middleware('permiso:notificaciones,ver')->name('notificaciones.index');
    Route::get('/notificaciones/crear', [NotificacionController::class, 'create'])->middleware('permiso:notificaciones,crear')->name('notificaciones.create');
    Route::post('/notificaciones', [NotificacionController::class, 'store'])->middleware('permiso:notificaciones,crear')->name('notificaciones.store');
    Route::patch('/notificaciones/{notificacion}/leida', [NotificacionController::class, 'marcarLeida'])->whereNumber('notificacion')->middleware('permiso:notificaciones,ver')->name('notificaciones.leida');
    Route::patch('/notificaciones/leidas', [NotificacionController::class, 'marcarTodasLeidas'])->middleware('permiso:notificaciones,ver')->name('notificaciones.leidas-todas');
    Route::delete('/notificaciones/{notificacion}', [NotificacionController::class, 'destroy'])->whereNumber('notificacion')->middleware('permiso:notificaciones,eliminar')->name('notificaciones.destroy');
    Route::post('/cambiar-contrasena', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::get('/seguridad/permisos', [SeguridadPermisosController::class, 'index'])->middleware('solo_administrador')->name('seguridad.permisos.index');
    Route::get('/seguridad/permisos/asignaciones', [SeguridadPermisosController::class, 'assignments'])->middleware('solo_administrador')->name('seguridad.permisos.assignments');
    Route::get('/seguridad/permisos/roles', [SeguridadPermisosController::class, 'roles'])->middleware('solo_administrador')->name('seguridad.permisos.roles');
    Route::put('/seguridad/permisos/roles/{role}', [SeguridadPermisosController::class, 'updateRole'])->middleware('solo_administrador')->name('seguridad.permisos.update');
    Route::get('/seguridad/permisos/roles/{role}', [SeguridadPermisosController::class, 'showRole'])->whereNumber('role')->middleware('solo_administrador')->name('seguridad.permisos.roles.show');
    Route::delete('/seguridad/permisos/roles/{role}', [SeguridadPermisosController::class, 'destroyRole'])->whereNumber('role')->middleware('solo_administrador')->name('seguridad.permisos.roles.destroy');
    Route::get('/seguridad/permisos/roles/{role}/permisos/{permission}', [SeguridadPermisosController::class, 'showAssignment'])->whereNumber(['role', 'permission'])->middleware('solo_administrador')->name('seguridad.permisos.assignment.show');
    Route::delete('/seguridad/permisos/roles/{role}/permisos/{permission}', [SeguridadPermisosController::class, 'destroyAssignment'])->whereNumber(['role', 'permission'])->middleware('solo_administrador')->name('seguridad.permisos.assignment.destroy');
    Route::get('/dashboard', DashboardController::class)->middleware('permiso:dashboard,ver')->name('dashboard.index');
    Route::get('/alertas/caducidad', [AlertaCaducidadController::class, 'index'])->middleware('permiso:alertas_caducidad,ver')->name('alertas.caducidad.index');
    Route::get('/alertas/caducidad/pdf', [AlertaCaducidadController::class, 'pdf'])->middleware('permiso:alertas_caducidad,ver')->name('alertas.caducidad.pdf');
    Route::get('/configuracion', [ConfiguracionController::class, 'index'])->middleware('permiso:settings,ver')->name('settings.index');
    Route::put('/configuracion', [ConfiguracionController::class, 'update'])->middleware('permiso:settings,editar')->name('settings.update');
    Route::get('/reportes', [ReporteController::class, 'index'])->middleware('permiso:reportes,ver')->name('reports.index');
    Route::get('/reportes/descargar', [ReporteController::class, 'descargar'])->middleware('permiso:reportes,ver')->name('reports.download');
    Route::post('/reportes/generar', [ReporteController::class, 'generar'])->middleware('permiso:reportes,crear')->name('reports.generate');
    Route::get('/reportes/{reporte}/pdf', [ReporteController::class, 'pdf'])->whereNumber('reporte')->middleware('permiso:reportes,ver')->name('reports.pdf');
    Route::get('/reportes/{reporte}', [ReporteController::class, 'pdf'])->whereNumber('reporte')->middleware('permiso:reportes,ver')->name('reports.show');
    Route::delete('/reportes/{reporte}', [ReporteController::class, 'eliminar'])->whereNumber('reporte')->middleware('permiso:reportes,eliminar')->name('reports.destroy');
    Route::post('/reportes/presupuesto', [ReporteController::class, 'guardarPresupuesto'])->middleware('permiso:reportes,editar')->name('reports.budget');
    Route::delete('/reportes/egresos/{egreso}', [ReporteController::class, 'eliminarEgreso'])->whereNumber('egreso')->middleware('permiso:reportes,eliminar')->name('reports.expenses.destroy');
    Route::post('/reportes/productos-danados', [ReporteController::class, 'guardarMerma'])->middleware('permiso:reportes,crear')->name('reports.spoilage.store');
    Route::resource('categorias', CategoriaController::class)->middleware('permiso:categorias');
    Route::resource('roles', RolController::class)->middleware('permiso:roles');
    Route::get('/productos/{producto}/pdf', [ProductoController::class, 'pdf'])
        ->whereNumber('producto')
        ->middleware('permiso:productos,ver')
        ->name('productos.pdf');
    Route::resource('productos', ProductoController::class)->middleware('permiso:productos');
    Route::get('/facturas/crear', [DetalleFacturaController::class, 'create'])
        ->middleware('permiso:detallefacturas,crear')
        ->name('detallefacturas.create');
    Route::post('/facturas', [DetalleFacturaController::class, 'store'])
        ->middleware('permiso:detallefacturas,crear')
        ->name('detallefacturas.store');
    Route::get('/facturas/{factura}/descargar', [FacturaController::class, 'download'])
        ->whereNumber('factura')
        ->middleware('permiso:facturas,ver')
        ->name('facturas.download');
    Route::get('/facturas/{factura}/pdf', [FacturaController::class, 'pdf'])
        ->whereNumber('factura')
        ->middleware('permiso:facturas,ver')
        ->name('facturas.pdf');
    Route::get('/detallefacturas', [DetalleFacturaController::class, 'index'])
        ->middleware('permiso:detallefacturas')
        ->name('detallefacturas.index');
    Route::resource('facturas', FacturaController::class)
        ->only(['index', 'show'])
        ->middleware('permiso:facturas');
    Route::resource('detallefacturas', DetalleFacturaController::class)
        ->only(['edit', 'update'])
        ->middleware('permiso:detallefacturas');
    Route::delete('/detallefacturas/{detallefactura}', [DetalleFacturaController::class, 'destroy'])
        ->whereNumber('detallefactura')
        ->middleware('permiso:facturas,eliminar')
        ->name('detallefacturas.destroy');
    Route::resource('proveedores', ProveedorController::class)->middleware('permiso:proveedores');
    Route::resource('usuarios', UsuarioController::class)->middleware('permiso:usuarios');
    Route::post('/usuarios/{id}/restablecer-contrasena', [UsuarioController::class, 'restablecerContrasena'])->middleware('permiso:usuarios,editar')->name('usuarios.restablecer-contrasena');
    Route::get('auditorias', [AuditoriaController::class, 'index'])->middleware('permiso:auditorias,ver')->name('auditorias.index');
    Route::delete('auditorias', [AuditoriaController::class, 'destroySelected'])->middleware('permiso:auditorias,eliminar')->name('auditorias.destroy-selected');
    Route::get('auditorias/{id}', [AuditoriaController::class, 'show'])->whereNumber('id')->middleware('permiso:auditorias,ver')->name('auditorias.show');
    Route::delete('auditorias/{id}', [AuditoriaController::class, 'destroy'])->whereNumber('id')->middleware('permiso:auditorias,eliminar')->name('auditorias.destroy');
    Route::get('/actas/{acta}/pdf', [ActaController::class, 'pdf'])
        ->whereNumber('acta')
        ->middleware('permiso:actas,ver')
        ->name('actas.pdf');
    Route::patch('/actas/{acta}/estado', [ActaController::class, 'actualizarEstado'])
        ->whereNumber('acta')
        ->middleware('permiso:actas,editar')
        ->name('actas.estado');
    Route::resource('actas', ActaController::class)->middleware('permiso:actas');
    Route::get('/contratos', [ContratoController::class, 'all'])
        ->middleware('permiso:contratos,ver')
        ->name('contratos.index');
    Route::get('/contratos/crear', [ContratoController::class, 'createGlobal'])
        ->middleware('permiso:contratos,crear')
        ->name('contratos.create');
    Route::post('/contratos/crear', [ContratoController::class, 'selectInmueble'])
        ->middleware('permiso:contratos,crear')
        ->name('contratos.select-inmueble');
    Route::get('/inmuebles/{inmueble}/archivos/{indice}', [InmobiliarioController::class, 'archivo'])->whereNumber(['inmueble', 'indice'])->middleware('permiso:inmuebles,ver')->name('inmuebles.archivos.show');
    Route::post('/inmuebles/{inmueble}/espacios', [InventarioArrendamientoController::class, 'storeEspacio'])
        ->whereNumber('inmueble')
        ->middleware('permiso:inmuebles,crear')
        ->name('inmuebles.espacios.store');
    Route::get('/inmuebles/{inmueble}/contratos/{contrato}/pdf', [ContratoController::class, 'pdf'])->whereNumber(['inmueble', 'contrato'])->middleware('permiso:contratos,ver')->name('inmuebles.contratos.pdf');
    Route::get('/inmuebles/{inmueble}/contratos/{contrato}/inventario', [InventarioArrendamientoController::class, 'index'])
        ->whereNumber(['inmueble', 'contrato'])
        ->middleware('permiso:contratos,ver')
        ->name('inmuebles.contratos.inventario.index');
    Route::post('/inmuebles/{inmueble}/contratos/{contrato}/inventario', [InventarioArrendamientoController::class, 'store'])
        ->whereNumber(['inmueble', 'contrato'])
        ->middleware('permiso:contratos,crear')
        ->name('inmuebles.contratos.inventario.store');
    Route::put('/inmuebles/{inmueble}/contratos/{contrato}/inventario/{inventario}', [InventarioArrendamientoController::class, 'update'])
        ->whereNumber(['inmueble', 'contrato', 'inventario'])
        ->middleware('permiso:contratos,editar')
        ->name('inmuebles.contratos.inventario.update');
    Route::resource('inmuebles', InmobiliarioController::class)->middleware('permiso:inmuebles');
    Route::resource('inmuebles.contratos', ContratoController::class)
        ->only(['index', 'create', 'store', 'show', 'destroy'])
        ->middleware('permiso:contratos');
    Route::get('/mi-inventario', [MiInventarioController::class, 'index'])
        ->name('mi-inventario.index');

    Route::get('/consultas', [ConsultasController::class, 'index'])->name('consultas.index');

    $consultasPorModulo = [
        'productos' => 'productos',
        'categorias' => 'categorias',
        'facturas' => 'facturas',
        'reportes' => 'reportes',
        'proveedores' => 'proveedores',
        'usuarios' => 'usuarios',
        'inmuebles' => 'inmuebles',
        'contratos' => 'contratos',
        'auditorias' => 'auditorias',
        'actas' => 'actas',
    ];

    foreach ($consultasPorModulo as $tipoConsulta => $permisoModulo) {
        Route::get("/consultas/{$tipoConsulta}", [ConsultasController::class, 'listar'])
            ->defaults('tipoConsulta', $tipoConsulta)
            ->middleware("permiso:{$permisoModulo},consultar")
            ->name("consultas.{$tipoConsulta}.index");

        Route::get("/consultas/{$tipoConsulta}/{id}", [ConsultasController::class, 'detalle'])
            ->whereNumber('id')
            ->defaults('tipoConsulta', $tipoConsulta)
            ->middleware("permiso:{$permisoModulo},consultar")
            ->name("consultas.{$tipoConsulta}.detalle");
    }

    Route::get('/consultas/reportes/registros/{tipoRegistro}/{id}', [ConsultasController::class, 'detalleReporte'])
        ->whereNumber('id')
        ->middleware('permiso:reportes,consultar')
        ->name('consultas.reportes.registro');
});
