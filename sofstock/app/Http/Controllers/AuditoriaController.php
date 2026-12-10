<?php

namespace App\Http\Controllers;

use App\Repositories\AuditoriaRepository;
use App\Models\Auditoria;
use App\Support\DataTableResponse;
use App\Support\DataTableActions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class AuditoriaController extends Controller
{
    protected AuditoriaRepository $auditoriaRepository;

    public function __construct(
        AuditoriaRepository $auditoriaRepository
    ) {
        $this->auditoriaRepository = $auditoriaRepository;
    }

    /**
     * Mostrar el historial de auditoría.
     */
    public function index(Request $request): View|JsonResponse
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'buscar_por' => ['nullable', 'string', 'max:50'],
            'usuario' => ['nullable', 'integer', 'min:1'],
            'accion' => ['nullable', 'string', 'max:50'],
            'modulo' => ['nullable', 'string', 'max:100'],
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => [
                'nullable',
                'date',
                'after_or_equal:fecha_desde',
            ],
        ]);

        $consulta = $this->auditoriaRepository->consulta(
            $filtros,
            (int) $request->user()->getAuthIdentifier()
        );

        if ($request->has('draw')) {
            $puedeEliminar = $request->user()->esAdministrador() || $request->user()->can('eliminar auditorias');
            $orden = $puedeEliminar
                ? [1 => 'created_at', 2 => 'id_usuario', 3 => 'accion', 4 => 'modulo', 5 => 'descripcion']
                : [0 => 'created_at', 1 => 'id_usuario', 2 => 'accion', 3 => 'modulo', 4 => 'descripcion'];

            return DataTableResponse::make($consulta, $request,
                ['accion', 'modulo', 'descripcion'],
                $orden,
                function (Auditoria $auditoria) use ($puedeEliminar): array {
                    $row = [];
                    if ($puedeEliminar) {
                        $row[] = '<input type="checkbox" name="auditorias[]" value="'.$auditoria->id_auditoria.'" form="eliminar-auditorias-seleccionadas" class="auditoria-seleccionada">';
                    }
                    $nombreUsuario = $auditoria->usuario
                        ? trim($auditoria->usuario->nombre.' '.($auditoria->usuario->apellido ?? ''))
                        : 'Usuario eliminado / Sistema';
                    $row[] = e($auditoria->created_at?->format('d/m/Y H:i:s') ?? 'Sin fecha');
                    $row[] = e($nombreUsuario);
                    $row[] = '<span class="rounded-full px-2 py-1">'.e(str_replace('_', ' ', $auditoria->accion)).'</span>';
                    $row[] = e($auditoria->modulo);
                    $row[] = e($auditoria->descripcion);
                    $actions = '<div class="inline-flex items-center gap-2">'.DataTableActions::link(route('auditorias.show', $auditoria->id_auditoria), 'eye', 'Ver detalle de auditoría');
                    if (auth()->user()?->can('eliminar auditorias')) {
                        $actions .= DataTableActions::delete(route('auditorias.destroy', $auditoria->id_auditoria), 'Eliminar auditoría', 'La auditoría solo se ocultará de tu historial. ¿Continuar?');
                    }
                    $row[] = $actions.'</div>';
                    return $row;
                },
                function ($query, string $term): void {
                    $like = '%'.$term.'%';
                    $query->where(function ($search) use ($like): void {
                        $search->where('accion', 'like', $like)
                            ->orWhere('modulo', 'like', $like)
                            ->orWhere('descripcion', 'like', $like)
                            ->orWhereHas('usuario', function ($userQuery) use ($like): void {
                                $userQuery->where('nombre', 'like', $like)->orWhere('apellido', 'like', $like);
                            });
                    });
                }
            );
        }

        $auditorias = $consulta->paginate(15)->withQueryString();

        $hayFiltros = collect($filtros)->except('buscar_por')->contains(fn ($valor): bool => filled($valor));

        return view('auditorias.index', compact('auditorias', 'filtros', 'hayFiltros'));
    }

    /**
     * Mostrar el detalle de un registro de auditoría.
     */
    public function show(Request $request, int $id): View
    {
        $auditoria = $this->auditoriaRepository->buscarPorId(
            $id,
            (int) $request->user()->getAuthIdentifier()
        );

        abort_if(
            $auditoria === null,
            404,
            'El registro de auditoría no existe.'
        );

        return view('auditorias.show', compact('auditoria'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $auditoria = $this->auditoriaRepository->buscarPorId(
            $id,
            (int) $request->user()->getAuthIdentifier()
        );

        abort_if($auditoria === null, 404, 'El registro de auditoría no existe.');

        $this->auditoriaRepository->ocultarParaUsuario(
            $id,
            (int) $request->user()->getAuthIdentifier()
        );

        return redirect()->route('auditorias.index')
            ->with('success', 'La auditoría se ocultó de tu historial. Los demás usuarios todavía podrán verla.');
    }

    public function destroySelected(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'seleccionar_todas' => ['nullable', 'boolean'],
            'auditorias' => ['required_unless:seleccionar_todas,1', 'array', 'min:1'],
            'auditorias.*' => ['required', 'integer', 'distinct', 'exists:auditorias,id_auditoria'],
        ]);

        $usuarioId = (int) $request->user()->getAuthIdentifier();
        $cantidad = filter_var(
            $datos['seleccionar_todas'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        )
            ? $this->auditoriaRepository->ocultarTodasParaUsuario($usuarioId)
            : $this->auditoriaRepository->ocultarVariasParaUsuario(
                $datos['auditorias'],
                $usuarioId
            );

        return redirect()->route('auditorias.index')
            ->with('success', "{$cantidad} auditoría(s) se ocultaron de tu historial. Los demás usuarios todavía podrán verlas.");
    }
}
