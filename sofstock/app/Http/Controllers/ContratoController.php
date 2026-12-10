<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Inmobiliario;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ContratoService;
use App\Support\ListSearch;
use App\Support\DataTableResponse;
use App\Support\DataTableActions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContratoController extends Controller
{
    private const TIPOS = ['Arrendamiento', 'Compraventa', 'Administración', 'Otro'];
    private const TIPOS_DOCUMENTO = [
        'Tarjeta de identidad',
        'Cédula de ciudadanía',
        'Cédula de extranjería',
        'Pasaporte',
    ];
    private const ESTADOS = ['Vigente', 'Finalizado', 'Cancelado'];

    public function __construct(private ContratoService $contratoService)
    {
    }

    public function all(Request $request)
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'buscar_por' => ['nullable', 'string', 'max:50'],
            'inmueble' => ['nullable', 'integer', 'exists:inmuebles,id_inmueble'],
            'tipo' => ['nullable', Rule::in(self::TIPOS)],
            'estado' => ['nullable', Rule::in(self::ESTADOS)],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);
        $consulta = Contrato::query()
            ->join('inmuebles', 'contratos.id_inmueble', '=', 'inmuebles.id_inmueble')
            ->select(
                'contratos.*',
                'inmuebles.codigo as inmueble_codigo',
                'inmuebles.direccion as inmueble_direccion',
                'inmuebles.ciudad as inmueble_ciudad'
            );

        ListSearch::apply($consulta, $filtros, [
            'numero' => 'contratos.numero_contrato',
            'contraparte' => 'contratos.nombre_contraparte',
            'documento' => 'contratos.documento_contraparte',
            'inmueble_codigo' => 'inmuebles.codigo',
            'direccion' => 'inmuebles.direccion',
            'ciudad' => 'inmuebles.ciudad',
        ], 'contratos.id_contrato');

        if (filled($filtros['inmueble'] ?? null)) {
            $consulta->where('contratos.id_inmueble', $filtros['inmueble']);
        }

        if (filled($filtros['tipo'] ?? null)) {
            $consulta->where('contratos.tipo_contrato', $filtros['tipo']);
        }

        if (filled($filtros['estado'] ?? null)) {
            $consulta->where('contratos.estado', $filtros['estado']);
        }

        if (filled($filtros['desde'] ?? null)) {
            $consulta->whereDate('contratos.fecha_inicio', '>=', $filtros['desde']);
        }

        if (filled($filtros['hasta'] ?? null)) {
            $consulta->whereDate('contratos.fecha_inicio', '<=', $filtros['hasta']);
        }

        $consulta->orderByDesc('contratos.fecha_inicio');

        if ($request->has('draw')) {
            return DataTableResponse::make($consulta, $request,
                ['contratos.numero_contrato', 'contratos.nombre_contraparte', 'contratos.documento_contraparte', 'inmuebles.codigo', 'inmuebles.direccion', 'inmuebles.ciudad'],
                [0 => 'contratos.numero_contrato', 1 => 'contratos.id_contrato', 2 => 'inmuebles.codigo', 3 => 'contratos.tipo_contrato', 4 => 'contratos.nombre_contraparte', 5 => 'contratos.fecha_inicio', 6 => 'contratos.estado'],
                function (Contrato $contrato): array {
                    $href = route('inmuebles.contratos.show', [$contrato->id_inmueble, $contrato->id_contrato]);
                    return [e($contrato->numero_contrato), $contrato->id_contrato, '<strong>'.e($contrato->inmueble_codigo).'</strong><br>'.e($contrato->inmueble_direccion.', '.$contrato->inmueble_ciudad), e($contrato->tipo_contrato), e($contrato->nombre_contraparte), $contrato->fecha_inicio?->format('d/m/Y').' – '.($contrato->fecha_fin?->format('d/m/Y') ?? 'Abierto'), e($contrato->estado), DataTableActions::link($href, 'eye', 'Ver contrato')];
                }
            );
        }

        $contratos = $consulta->paginate(10)->withQueryString();
        $inmuebles = Inmobiliario::query()->orderBy('codigo')->get(['id_inmueble', 'codigo']);
        $hayFiltros = collect($filtros)->except('buscar_por')->contains(fn ($valor): bool => filled($valor));

        return view('contratos.all', compact('contratos', 'inmuebles', 'filtros', 'hayFiltros'));
    }

    public function createGlobal()
    {
        $inmuebles = Inmobiliario::orderBy('codigo')->get([
            'id_inmueble',
            'codigo',
            'direccion',
            'ciudad',
        ]);

        return view('contratos.select-inmueble', compact('inmuebles'));
    }

    public function selectInmueble(Request $request)
    {
        $validated = $request->validate([
            'inmuebles' => ['required', 'array', 'min:1'],
            'inmuebles.*' => ['required', 'integer', 'distinct', 'exists:inmuebles,id_inmueble'],
        ]);

        $ids = array_map('intval', $validated['inmuebles']);
        $request->session()->put('contrato_inmuebles', $ids);

        return redirect()->route('inmuebles.contratos.create', $ids[0]);
    }

    public function index(Request $request, int $inmueble)
    {
        $inmobiliario = Inmobiliario::findOrFail($inmueble);
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'buscar_por' => ['nullable', 'string', 'max:50'],
            'tipo' => ['nullable', Rule::in(self::TIPOS)],
            'estado' => ['nullable', Rule::in(self::ESTADOS)],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);
        $consulta = $this->contratoService->consultaPorInmueble($inmueble, $filtros);

        if ($request->has('draw')) {
            $usuario = $request->user();
            $puedeEliminar = $usuario?->esAdministrador()
                || ($usuario?->can('acceder contratos') && $usuario?->can('eliminar contratos'));

            return DataTableResponse::make($consulta, $request,
                ['numero_contrato', 'tipo_contrato', 'nombre_contraparte', 'documento_contraparte', 'cargo_contraparte'],
                [0 => 'id_contrato', 1 => 'numero_contrato', 2 => 'tipo_contrato', 3 => 'nombre_contraparte', 4 => 'cargo_contraparte', 5 => 'fecha_inicio', 6 => 'estado'],
                function (Contrato $contrato) use ($inmobiliario, $puedeEliminar): array {
                    $actions = '<div class="flex justify-end gap-2">'.DataTableActions::link(route('inmuebles.contratos.show', [$inmobiliario->id_inmueble, $contrato->id_contrato]), 'eye', 'Ver contrato');
                    if ($puedeEliminar) {
                        $actions .= DataTableActions::delete(route('inmuebles.contratos.destroy', [$inmobiliario->id_inmueble, $contrato->id_contrato]), 'Eliminar contrato', '¿Deseas eliminar este contrato?');
                    }
                    return [$contrato->id_contrato, e($contrato->numero_contrato), e($contrato->tipo_contrato), e($contrato->nombre_contraparte), e($contrato->cargo_contraparte ?: 'No especificado'), $contrato->fecha_inicio?->format('d/m/Y').' – '.($contrato->fecha_fin?->format('d/m/Y') ?? 'Abierto'), e($contrato->estado), $actions.'</div>'];
                }
            );
        }

        $contratos = $consulta->paginate(10)->withQueryString();
        $hayFiltros = collect($filtros)->except('buscar_por')->contains(fn ($valor): bool => filled($valor));

        return view('contratos.index', compact('inmobiliario', 'contratos', 'filtros', 'hayFiltros'));
    }

    public function create(int $inmueble)
    {
        $inmobiliario = Inmobiliario::findOrFail($inmueble);
        $idsSeleccionados = session('contrato_inmuebles', [$inmueble]);
        $inmueblesSeleccionados = Inmobiliario::whereIn('id_inmueble', $idsSeleccionados)
            ->orderBy('codigo')
            ->get();
        $arrendatarios = Usuario::query()
            ->where('activo', true)
            ->orderBy('apellido')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'apellido', 'correo']);

        return view('contratos.create', [
            'inmobiliario' => $inmobiliario,
            'inmueblesSeleccionados' => $inmueblesSeleccionados,
            'arrendatarios' => $arrendatarios,
            'tipos' => self::TIPOS,
            'tiposDocumento' => self::TIPOS_DOCUMENTO,
            'estados' => self::ESTADOS,
            'rolesFirmantes' => $this->rolesFirmantes(),
            'usuariosFirmantes' => $this->usuariosFirmantes(),
            'rolesFirmantesIniciales' => old('roles_firmantes', []),
        ]);
    }

    public function store(Request $request, int $inmueble)
    {
        Inmobiliario::findOrFail($inmueble);
        $datos = $this->validar($request);
        $idsSesion = collect(session('contrato_inmuebles', [$inmueble]))
            ->map(fn ($id): int => (int) $id)
            ->filter()
            ->unique()
            ->values();
        $datos['inmuebles'] = $idsSesion->isNotEmpty() ? $idsSesion->all() : [$inmueble];
        $contrato = $this->contratoService->crear($inmueble, $datos);

        return redirect()
            ->route('inmuebles.contratos.index', $inmueble)
            ->with('success', 'Contrato registrado correctamente.');
    }

    public function show(int $inmueble, int $contrato)
    {
        $inmobiliario = Inmobiliario::findOrFail($inmueble);
        $contrato = $this->contratoService->obtener($inmueble, $contrato);

        return view('contratos.show', compact('inmobiliario', 'contrato'));
    }

    public function pdf(int $inmueble, int $contrato)
    {
        $inmobiliario = Inmobiliario::findOrFail($inmueble);
        $contrato = $this->contratoService->obtener($inmueble, $contrato);

        return view('contratos.pdf', compact('inmobiliario', 'contrato'));
    }

    public function destroy(int $inmueble, int $contrato)
    {
        $this->contratoService->eliminar($inmueble, $contrato);

        return redirect()
            ->route('inmuebles.contratos.index', $inmueble)
            ->with('success', 'Contrato eliminado correctamente.');
    }

    private function validar(Request $request): array
    {
        $this->normalizarValor($request);

        return $request->validate([
            'numero_contrato' => ['required', 'string', 'max:50', Rule::unique('contratos', 'numero_contrato')],
            'tipo_contrato' => ['required', 'string', Rule::in(self::TIPOS)],
            'nombre_contraparte' => ['required', 'string', 'max:150'],
            'cargo_contraparte' => ['required', 'string', 'max:150'],
            'id_arrendatario' => [
                Rule::requiredIf($request->input('tipo_contrato') === 'Arrendamiento'),
                'nullable',
                'integer',
                Rule::exists('usuarios', 'id')->where('activo', true),
            ],
            'roles_firmantes' => ['nullable', 'array'],
            'roles_firmantes.*' => ['required', 'integer', 'distinct', 'exists:roles,id_rol'],
            'tipo_documento_contraparte' => ['nullable', 'string', Rule::in(self::TIPOS_DOCUMENTO)],
            'documento_contraparte' => ['nullable', 'string', 'max:50'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'valor' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'estado' => ['required', 'string', Rule::in(self::ESTADOS)],
            'observaciones' => ['nullable', 'string'],
            'objeto' => ['nullable', 'string'],
            'obligaciones' => ['nullable', 'string'],
            'clausulas' => ['nullable', 'string'],
            'lugar_firma' => ['nullable', 'string', 'max:150'],
        ]);
    }

    private function normalizarValor(Request $request): void
    {
        $valor = $request->input('valor');
        if (! is_string($valor) || trim($valor) === '') {
            return;
        }

        $valor = trim($valor);
        if (str_contains($valor, ',')) {
            $valor = str_replace(',', '.', str_replace('.', '', $valor));
        } elseif (preg_match('/^\d{1,3}(?:\.\d{3})+$/', $valor) === 1) {
            $valor = str_replace('.', '', $valor);
        }

        $request->merge(['valor' => $valor]);
    }

    private function rolesFirmantes()
    {
        return Rol::query()
            ->orderBy('nombre_rol')
            ->get(['id_rol', 'nombre_rol']);
    }

    private function usuariosFirmantes(): array
    {
        return Usuario::query()
            ->where('activo', true)
            ->with('rol')
            ->orderBy('apellido')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'apellido', 'id_rol'])
            ->map(fn (Usuario $usuario): array => [
                'id' => $usuario->id,
                'id_rol' => (int) $usuario->id_rol,
                'nombre' => trim($usuario->nombre.' '.$usuario->apellido),
                'cargo' => $usuario->rol?->nombre_rol ?? 'Sin cargo',
            ])
            ->values()
            ->all();
    }
}
