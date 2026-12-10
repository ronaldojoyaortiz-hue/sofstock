<?php

namespace App\Http\Controllers;

use App\Models\Notificacion;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\RolUsuarioService;
use App\Support\ListSearch;
use App\Support\DataTableResponse;
use App\Support\DataTableActions;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role as PermissionRole;

class UsuarioController extends Controller
{
    public function account(Request $request)
    {
        return view('usuario.account', ['usuario' => $request->user()]);
    }

    private function esAdministrador(): bool
    {
        return auth()->user()?->esAdministrador() ?? false;
    }

    private function autorizarUsuario($id): void
    {
        if ($this->esAdministrador()) {
            return;
        }

        abort_unless(
            (string) $id === (string) auth()->id(),
            403
        );
    }

    private function autorizarAdministrador(): void
    {
        abort_unless($this->esAdministrador(), 403);
    }

    public function index(Request $request)
    {
        $puedeFiltrar = $this->esAdministrador();
        $filtros = [];
        $roles = collect();
        $consulta = Usuario::with(['rol', 'roles']);

        if ($puedeFiltrar) {
            $filtros = $request->validate([
                'buscar' => ['nullable', 'string', 'max:100'],
                'buscar_por' => ['nullable', 'string', 'max:50'],
                'rol' => ['nullable', 'integer', 'exists:roles,id_rol'],
                'estado' => ['nullable', Rule::in(['activo', 'inactivo'])],
            ]);

            $roles = Rol::query()->orderBy('nombre_rol')->get();

            if (filled($filtros['buscar'] ?? null)) {
                ListSearch::apply($consulta, $filtros, [
                    'nombre' => 'nombre',
                    'apellido' => 'apellido',
                    'correo' => 'correo',
                    'documento' => 'documento',
                ]);
            }

            if (filled($filtros['rol'] ?? null)) {
                $rolSeleccionado = $roles->firstWhere('id_rol', (int) $filtros['rol']);

                if ($rolSeleccionado) {
                    $nombreRol = mb_strtolower(trim($rolSeleccionado->nombre_rol));
                    $consulta->where(function ($query) use ($rolSeleccionado, $nombreRol): void {
                        $query->where('id_rol', $rolSeleccionado->id_rol)
                            ->orWhereHas('roles', fn ($rolesPermisos) => $rolesPermisos
                                ->where('guard_name', 'web')
                                ->whereRaw('LOWER(TRIM(name)) = ?', [$nombreRol]));
                    });
                }
            }

            if (filled($filtros['estado'] ?? null)) {
                $consulta->where('activo', $filtros['estado'] === 'activo');
            }
        } else {
            $consulta->where('id', auth()->id());
        }

        if ($request->has('draw')) {
            return DataTableResponse::make($consulta, $request,
                ['id', 'nombre', 'apellido', 'correo', 'documento'],
                ['id', 'nombre', 'correo', 'id_rol', 'activo'],
                function (Usuario $usuario): array {
                    $user = auth()->user();
                    $rolesUsuario = $usuario->roles->pluck('name')->filter()->values();
                    if ($rolesUsuario->isEmpty() && $usuario->rol) {
                        $rolesUsuario->push($usuario->rol->nombre_rol);
                    }
                    $actions = '<div class="flex justify-end gap-2">';
                    if ($user?->can('ver usuarios')) {
                        $actions .= DataTableActions::link(route('usuarios.show', $usuario->id), 'eye', 'Ver usuario');
                    }
                    if ($user?->can('editar usuarios')) {
                        $actions .= DataTableActions::link(route('usuarios.edit', $usuario->id), 'pencil', 'Editar usuario');
                    }
                    if ($user?->can('eliminar usuarios')) {
                        $actions .= DataTableActions::delete(route('usuarios.destroy', $usuario->id), 'Eliminar usuario', '¿Deseas eliminar este usuario?');
                    }
                    return [$usuario->id, e(trim($usuario->nombre.' '.$usuario->apellido)), e($usuario->correo), e($rolesUsuario->join(', ') ?: 'Sin rol asignado'), $usuario->activo ? 'Activo' : 'Inactivo', $actions.'</div>'];
                }
            );
        }


        $usuarios = $consulta->paginate(15)->withQueryString();
        $hayFiltros = collect($filtros)->except('buscar_por')->contains(fn ($valor): bool => filled($valor));

        return view('usuario.index', compact(
            'usuarios',
            'roles',
            'filtros',
            'puedeFiltrar',
            'hayFiltros'
        ));
    }

    public function create()
    {
        $this->autorizarAdministrador();

        $roles = app(RolUsuarioService::class)->rolesDisponibles();

        return view('usuario.create', [
            'roles' => $roles,
            'rolesAdicionalesSeleccionados' => [],
            'tiposDocumento' => Usuario::TIPOS_DOCUMENTO,
            'generos' => Usuario::GENEROS,
        ]);
    }

    public function store(Request $request)
    {
        $this->autorizarAdministrador();
        $request->merge([
            'correo' => Usuario::normalizarCorreo($request->input('correo')),
        ]);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'correo' => [
                'required',
                'email',
                'max:150',
                'unique:usuarios,correo',
            ],
            'telefono' => ['nullable', 'string', 'max:20'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'genero' => [
                'nullable',
                Rule::in(Usuario::GENEROS),
            ],
            'genero_detalle' => [
                'nullable',
                'string',
                'max:100',
            ],
            'tipo_documento' => [
                'nullable',
                Rule::in(Usuario::TIPOS_DOCUMENTO),
            ],
            'documento' => [
                'nullable',
                'string',
                'max:30',
                'unique:usuarios,documento',
            ],
            'contrasena' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [
                'integer',
                'distinct',
                Rule::exists('roles', 'id_rol')->where(
                    fn ($query) => $query->whereRaw(
                        'LOWER(TRIM(nombre_rol)) NOT IN (?, ?, ?)',
                        ['administrador', 'pendiente', 'secretaria']
                    )
                ),
            ],
        ]);

        $contrasenaOriginal = $validated['contrasena'];
        $rolesSeleccionados = array_values(array_unique(array_map(
            'intval',
            $validated['roles'] ?? []
        )));
        unset($validated['roles']);
        $validated['id_rol'] = $rolesSeleccionados[0];

        $validated['contrasena'] = Hash::make($contrasenaOriginal);
        $validated['contrasena_cifrada'] = Crypt::encryptString(
            $contrasenaOriginal
        );

        $validated['activo'] = $request->boolean('activo');

        if (($validated['genero'] ?? null) !== 'Otro') {
            $validated['genero_detalle'] = null;
        }

        DB::transaction(function () use ($validated, $rolesSeleccionados): void {
            app(RolUsuarioService::class)->validarDisponibilidad($rolesSeleccionados);

            $usuario = Usuario::create($validated);
            $this->sincronizarRoles($usuario, $rolesSeleccionados);
        });

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Usuario creado correctamente.');
    }

    public function show($id)
    {
        $this->autorizarUsuario($id);

        $usuario = Usuario::with(['rol', 'roles'])->findOrFail($id);

        $contrasenaVisible = null;

        if (! empty($usuario->contrasena_cifrada)) {
            try {
                $contrasenaVisible = Crypt::decryptString(
                    $usuario->contrasena_cifrada
                );
            } catch (DecryptException $exception) {
                $contrasenaVisible = null;
            }
        }

        return view(
            'usuario.show',
            compact('usuario', 'contrasenaVisible')
        );
    }

    public function edit($id)
    {
        $this->autorizarUsuario($id);

        $usuario = Usuario::with('roles')->findOrFail($id);

        if ($this->esAdministrador()) {
            $roles = app(RolUsuarioService::class)->rolesDisponibles((int) $usuario->id);
        } else {
            $roles = collect();
        }

        if ($usuario->rol && ! $roles->contains('id_rol', $usuario->id_rol)) {
            $roles->prepend($usuario->rol);
        }

        $nombresRolesAsignados = $usuario->roles
            ->pluck('name')
            ->map(fn (string $nombre): string => mb_strtolower(trim($nombre)));
        $rolesAdicionalesSeleccionados = $roles
            ->reject(fn (Rol $rol): bool => (int) $rol->id_rol === (int) $usuario->id_rol)
            ->filter(fn (Rol $rol): bool => $nombresRolesAsignados->contains(
                mb_strtolower(trim($rol->nombre_rol))
            ))
            ->pluck('id_rol')
            ->all();

        return view('usuario.edit', [
            'usuario' => $usuario,
            'roles' => $roles,
            'rolesAdicionalesSeleccionados' => $rolesAdicionalesSeleccionados,
            'tiposDocumento' => Usuario::TIPOS_DOCUMENTO,
            'generos' => Usuario::GENEROS,
        ]);
    }

    public function update(Request $request, $id)
    {
        $this->autorizarUsuario($id);
        $request->merge([
            'correo' => Usuario::normalizarCorreo($request->input('correo')),
        ]);

        $usuario = Usuario::findOrFail($id);

        if ($this->esAdministrador()) {
            $validated = $request->validate([
                'nombre' => ['required', 'string', 'max:100'],
                'apellido' => ['required', 'string', 'max:100'],
                'correo' => [
                    'required',
                    'email',
                    'max:150',
                    Rule::unique('usuarios', 'correo')->ignore($usuario->id, 'id'),
                ],
                'telefono' => ['nullable', 'string', 'max:20'],
                'direccion' => ['nullable', 'string', 'max:255'],
                'genero' => [
                    'nullable',
                    Rule::in(Usuario::GENEROS),
                ],
                'genero_detalle' => [
                    'nullable',
                    'string',
                    'max:100',
                ],
                'tipo_documento' => [
                    'nullable',
                    Rule::in(Usuario::TIPOS_DOCUMENTO),
                ],
                'documento' => [
                    'nullable',
                    'string',
                    'max:30',
                    Rule::unique('usuarios', 'documento')->ignore($usuario->id, 'id'),
                ],
                'id_rol' => [
                    'required',
                    $usuario->esAdministrador()
                        ? Rule::in([$usuario->id_rol])
                        : Rule::exists('roles', 'id_rol')->where(
                            fn ($query) => $query->whereRaw(
                                'LOWER(TRIM(nombre_rol)) NOT IN (?, ?, ?)',
                                ['administrador', 'pendiente', 'secretaria']
                            )
                        ),
                ],
                'activo' => ['required', 'boolean'],
            ]);

            if (! $usuario->esAdministrador()) {
                $validatedRoles = $request->validate([
                    'roles' => ['nullable', 'array', 'min:1'],
                    'roles.*' => [
                        'integer',
                        'distinct',
                        Rule::exists('roles', 'id_rol')->where(
                            fn ($query) => $query->whereRaw(
                                'LOWER(TRIM(nombre_rol)) NOT IN (?, ?, ?)',
                                ['administrador', 'pendiente', 'secretaria']
                            )
                        ),
                    ],
                ]);
                $validated['roles'] = $validatedRoles['roles'] ?? [];
            }

            $validated['activo'] = $request->boolean('activo');
        } else {
            $validated = $request->validate([
                'nombre' => ['required', 'string', 'max:100'],
                'apellido' => ['required', 'string', 'max:100'],
                'correo' => [
                    'required',
                    'email',
                    'max:150',
                    Rule::unique('usuarios', 'correo')->ignore($usuario->id, 'id'),
                ],
                'telefono' => ['nullable', 'string', 'max:20'],
                'direccion' => ['nullable', 'string', 'max:255'],
                'genero' => [
                    'nullable',
                    Rule::in(Usuario::GENEROS),
                ],
                'genero_detalle' => [
                    'nullable',
                    'string',
                    'max:100',
                ],
                'tipo_documento' => [
                    'nullable',
                    Rule::in(Usuario::TIPOS_DOCUMENTO),
                ],
                'documento' => [
                    'nullable',
                    'string',
                    'max:30',
                    Rule::unique('usuarios', 'documento')->ignore($usuario->id, 'id'),
                ],
            ]);
        }

        if (($validated['genero'] ?? null) !== 'Otro') {
            $validated['genero_detalle'] = null;
        }

        $validated['fecha_actualizacion'] = now();
        $estadoActivoSolicitado = $validated['activo'] ?? $usuario->activo;
        $rolesSeleccionados = null;
        if ($this->esAdministrador() && ! $usuario->esAdministrador()) {
            $rolesSeleccionados = array_values(array_unique(array_map(
                'intval',
                array_merge([(int) $validated['id_rol']], $validated['roles'] ?? [])
            )));
        }
        unset($validated['roles']);

        $actualizado = DB::transaction(function () use (
            $usuario,
            $validated,
            $estadoActivoSolicitado,
            $rolesSeleccionados
        ): bool {
            $usuarioBloqueado = Usuario::query()
                ->lockForUpdate()
                ->findOrFail($usuario->id);

            if ($rolesSeleccionados !== null) {
                app(RolUsuarioService::class)->validarDisponibilidad(
                    $rolesSeleccionados,
                    (int) $usuarioBloqueado->id
                );
            }

            if (
                $usuarioBloqueado->esAdministrador() &&
                $usuarioBloqueado->activo &&
                ! $estadoActivoSolicitado &&
                (
                    (int) $usuarioBloqueado->id === (int) auth()->id() ||
                    ! Usuario::administradores()
                        ->where('activo', true)
                        ->where('usuarios.id', '!=', $usuarioBloqueado->id)
                        ->lockForUpdate()
                        ->exists()
                )
            ) {
                return false;
            }

            $usuarioBloqueado->update($validated);
            if ($rolesSeleccionados !== null) {
                $this->sincronizarRoles($usuarioBloqueado, $rolesSeleccionados);
            }

            return true;
        });

        if (! $actualizado) {
            return back()
                ->withErrors([
                    'activo' => (int) $usuario->id === (int) auth()->id()
                        ? 'Para desactivar tu propia cuenta, usa la opción “Mi cuenta”.'
                        : 'No se puede desactivar al único administrador activo.',
                ])
                ->withInput();
        }

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Perfil actualizado correctamente.');
    }

    private function sincronizarRoles(Usuario $usuario, array $idsRolesLegados): void
    {
        $nombresRoles = Rol::query()
            ->whereIn('id_rol', $idsRolesLegados)
            ->pluck('nombre_rol');

        $rolesPermisos = $nombresRoles->map(
            fn (string $nombre): PermissionRole => PermissionRole::findOrCreate(trim($nombre), 'web')
        );

        $usuario->syncRoles($rolesPermisos);
    }

    public function restablecerContrasena($id)
    {
        $usuario = Usuario::findOrFail($id);

        $contrasenaTemporal = Str::password(12);

        $usuario->contrasena = Hash::make($contrasenaTemporal);

        $usuario->contrasena_cifrada = Crypt::encryptString(
            $contrasenaTemporal
        );

        $usuario->fecha_actualizacion = now();

        $usuario->save();

        return redirect()
            ->route('usuarios.show', $usuario->id)
            ->with('success', 'Contraseña restablecida correctamente.')
            ->with('contrasenaTemporal', $contrasenaTemporal);
    }

    public function destroy($id)
    {
        $this->autorizarAdministrador();
        $usuario = Usuario::findOrFail($id);

        if ($usuario->esAdministrador()) {
            if (Usuario::administradores()->count() <= 1) {
                return redirect()->route('usuarios.index')
                    ->with('error', 'No se puede eliminar al único administrador del sistema.');
            }
        }

        $usuario->delete();

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Usuario eliminado correctamente.');
    }

    public function deactivateOwnAccount(Request $request): RedirectResponse
    {
        $request->validate([
            'contrasena_actual' => ['required', 'current_password:web'],
            'confirmar_desactivacion' => ['required', 'accepted'],
        ]);

        $usuario = $request->user();
        $desactivado = DB::transaction(function () use ($usuario): bool {
            $usuario = Usuario::query()->lockForUpdate()->findOrFail($usuario->id);
            $administradores = Usuario::administradores()
                ->where('activo', true)
                ->where('usuarios.id', '!=', $usuario->id)
                ->lockForUpdate()
                ->get(['usuarios.id']);

            if ($administradores->isEmpty()) {
                return false;
            }

            $usuario->forceFill([
                'activo' => false,
                'fecha_actualizacion' => now(),
            ])->save();

            $notificacion = Notificacion::create([
                'usuario_emisor_id' => $usuario->id,
                'titulo' => 'Usuario desactivó su cuenta',
                'mensaje' => "{$usuario->nombre} {$usuario->apellido} ({$usuario->correo}) desactivó su cuenta. Un administrador puede reactivarla desde Usuarios.",
                'tipo' => Notificacion::TIPO_CUENTA_DESACTIVADA,
                'datos' => ['usuario_id' => $usuario->id],
            ]);
            $notificacion->usuariosDestinatarios()->sync($administradores->modelKeys());

            return true;
        });

        if (! $desactivado) {
            return back()->withErrors([
                'contrasena_actual' => 'No se puede desactivar la cuenta porque no hay otro administrador activo que pueda reactivarla.',
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Tu cuenta quedó desactivada. Un administrador puede reactivarla.');
    }
}
