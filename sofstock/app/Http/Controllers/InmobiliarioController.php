<?php

namespace App\Http\Controllers;

use App\Models\Inmobiliario;
use App\Services\InmobiliarioService;
use App\Support\DataTableResponse;
use App\Support\DataTableActions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class InmobiliarioController extends Controller
{
    protected InmobiliarioService $service;

    public function __construct(InmobiliarioService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'buscar_por' => ['nullable', 'string', 'max:50'],
            'tipo' => ['nullable', 'string', 'max:50'],
            'estado' => ['nullable', Rule::in(['Disponible', 'Ocupado', 'Mantenimiento', 'Inactivo'])],
        ]);
        $consulta = $this->service->consultaListado($filtros);

        if ($request->has('draw')) {
            return DataTableResponse::make($consulta, $request,
                ['codigo', 'tipo_inmueble', 'direccion', 'ciudad', 'estado'],
                ['codigo', 'tipo_inmueble', 'direccion', 'ciudad', 'estado'],
                function (Inmobiliario $inmueble): array {
                    $user = auth()->user();
                    $actions = '<div class="flex justify-end gap-2">';
                    if ($user?->can('ver inmuebles')) {
                        $actions .= DataTableActions::link(route('inmuebles.show', $inmueble->id_inmueble), 'eye', 'Ver inmueble');
                    }
                    if ($user?->can('editar inmuebles')) {
                        $actions .= DataTableActions::link(route('inmuebles.edit', $inmueble->id_inmueble), 'pencil', 'Editar inmueble');
                    }
                    if ($user?->can('eliminar inmuebles')) {
                        $actions .= DataTableActions::delete(route('inmuebles.destroy', $inmueble->id_inmueble), 'Eliminar inmueble', '¿Deseas eliminar este inmueble?');
                    }
                    return [e($inmueble->codigo), e($inmueble->tipo_inmueble), e($inmueble->direccion), e($inmueble->ciudad), e($inmueble->estado), $actions.'</div>'];
                }
            );
        }

        $inmobiliarios = $consulta->paginate(10)->withQueryString();
        $tiposInmueble = Inmobiliario::query()
            ->whereNotNull('tipo_inmueble')
            ->distinct()
            ->orderBy('tipo_inmueble')
            ->pluck('tipo_inmueble');
        $hayFiltros = collect($filtros)->except('buscar_por')->contains(fn ($valor): bool => filled($valor));

        return view('inmobiliarios.index', compact('inmobiliarios', 'tiposInmueble', 'filtros', 'hayFiltros'));
    }

    public function create()
    {
        return view('inmobiliarios.create');
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:30',
                'unique:inmuebles,codigo',
            ],
            'tipo_inmueble' => ['required', 'string', 'max:50'],
            'descripcion' => ['nullable', 'string'],
            'direccion' => ['required', 'string', 'max:255'],
            'ciudad' => ['required', 'string', 'max:100'],
            'area_m2' => ['nullable', 'numeric', 'min:0'],
            'estado' => [
                'required',
                Rule::in([
                    'Disponible',
                    'Ocupado',
                    'Mantenimiento',
                    'Inactivo',
                ]),
            ],
            'observaciones' => ['nullable', 'string'],
        ]);

        $inmobiliario = $this->service->crear($datos);

        return redirect()
            ->route('inmuebles.index')
            ->with('success', 'Inmobiliario registrado correctamente.');
    }

    public function show(int $id)
    {
        $inmobiliario = $this->service->obtener($id);
        $inmobiliario->load([
            'espacios' => fn ($query) => $query->orderBy('nombre'),
            'contratos' => fn ($query) => $query->orderByDesc('fecha_inicio'),
        ]);

        return view('inmobiliarios.show', compact('inmobiliario'));
    }

    public function edit(int $id)
    {
        $inmobiliario = $this->service->obtener($id);

        return view('inmobiliarios.edit', compact('inmobiliario'));
    }

    public function update(Request $request, int $id)
    {
        $inmobiliario = $this->service->obtener($id);

        $datos = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:30',
                Rule::unique('inmuebles', 'codigo')
                    ->ignore($inmobiliario->id_inmueble, 'id_inmueble'),
            ],
            'tipo_inmueble' => ['required', 'string', 'max:50'],
            'descripcion' => ['nullable', 'string'],
            'direccion' => ['required', 'string', 'max:255'],
            'ciudad' => ['required', 'string', 'max:100'],
            'area_m2' => ['nullable', 'numeric', 'min:0'],
            'estado' => [
                'required',
                Rule::in([
                    'Disponible',
                    'Ocupado',
                    'Mantenimiento',
                    'Inactivo',
                ]),
            ],
            'observaciones' => ['nullable', 'string'],
        ]);

        $this->service->actualizar($id, $datos);

        return redirect()
            ->route('inmuebles.index')
            ->with('success', 'Inmobiliario actualizado correctamente.');
    }

    public function destroy(int $id)
    {
        $this->service->eliminar($id);

        return redirect()
            ->route('inmuebles.index')
            ->with('success', 'Inmobiliario eliminado correctamente.');
    }

    public function archivo(int $inmueble, int $indice)
    {
        $inmobiliario = $this->service->obtener($inmueble);
        $archivo = $inmobiliario->archivos[$indice] ?? null;

        abort_unless(is_array($archivo) && isset($archivo['path'], $archivo['name']), 404);

        $mime = $archivo['mime'] ?? 'application/octet-stream';
        $disposition = str_starts_with($mime, 'image/') || $mime === 'application/pdf'
            ? 'inline'
            : 'attachment';

        return Storage::disk('local')->response($archivo['path'], $archivo['name'], ['Content-Type' => $mime], $disposition);
    }

}
