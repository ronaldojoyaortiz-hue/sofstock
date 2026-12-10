<?php

namespace App\Http\Controllers;

use App\Services\ProveedoresServices;
use App\Models\Proveedores;
use App\Support\DataTableResponse;
use App\Support\DataTableActions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProveedorController extends Controller
{
    public function __construct(private ProveedoresServices $proveedoresService) {}

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'buscar_por' => ['nullable', 'string', 'max:50'],
            'estado' => ['nullable', Rule::in(['activo', 'inactivo'])],
        ]);
        $consulta = $this->proveedoresService->consultaListado($filtros);

        if ($request->has('draw')) {
            return DataTableResponse::make($consulta, $request,
                ['razon_social', 'nit', 'contacto_nombre', 'correo', 'telefono', 'direccion'],
                ['razon_social', 'nit', 'activo'],
                function (Proveedores $proveedor): array {
                    $user = auth()->user();
                    $actions = '<div class="flex justify-end gap-2">';
                    if ($user?->can('ver proveedores')) {
                        $actions .= DataTableActions::link(route('proveedores.show', $proveedor->id_proveedor), 'eye', 'Ver proveedor');
                    }
                    if ($user?->can('editar proveedores')) {
                        $actions .= DataTableActions::link(route('proveedores.edit', $proveedor->id_proveedor), 'pencil', 'Editar proveedor');
                    }
                    if ($user?->can('eliminar proveedores')) {
                        $actions .= DataTableActions::delete(route('proveedores.destroy', $proveedor->id_proveedor), 'Eliminar proveedor', '¿Deseas eliminar este proveedor?');
                    }
                    return [e($proveedor->razon_social), e($proveedor->nit ?? '-'), $proveedor->activo ? 'Activo' : 'Inactivo', $actions.'</div>'];
                }
            );
        }

        $proveedores = $consulta->paginate(15)->withQueryString();
        $hayFiltros = collect($filtros)->except('buscar_por')->contains(fn ($valor): bool => filled($valor));

        return view('proveedores.index', compact('proveedores', 'filtros', 'hayFiltros'));
    }

    public function create()
    {
        return view('proveedores.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'razon_social' => 'required|string|max:150',
            'nit' => 'nullable|string|max:20|unique:proveedores,nit',
            'contacto_nombre' => 'nullable|string|max:100',
            'correo' => 'nullable|email|max:150',
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string',
            'activo' => 'nullable|boolean',
        ]);

        $this->proveedoresService->guardar($validated);

        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor creado correctamente.');
    }

    public function show($id)
    {
        $proveedor = $this->proveedoresService->buscar($id);

        return view('proveedores.show', compact('proveedor'));
    }

    public function edit($id)
    {
        $proveedor = $this->proveedoresService->buscar($id);

        return view('proveedores.edit', compact('proveedor'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'razon_social' => 'required|string|max:150',
            'nit' => 'nullable|string|max:20|unique:proveedores,nit,' . $id . ',id_proveedor',
            'contacto_nombre' => 'nullable|string|max:100',
            'correo' => 'nullable|email|max:150',
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string',
            'activo' => 'nullable|boolean',
        ]);

        $this->proveedoresService->actualizar($id, $validated);

        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor actualizado correctamente.');
    }

    public function destroy($id)
    {
        $this->proveedoresService->eliminar($id);

        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor eliminado correctamente.');
    }
}
