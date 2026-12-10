<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Categoria;
use App\Support\ListSearch;
use App\Support\DataTableResponse;
use App\Support\DataTableActions;
use Illuminate\Validation\Rule;

class CategoriaController extends Controller
{
    /**
     * Mostrar el listado de recursos.
     */
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'buscar_por' => ['nullable', 'string', 'max:50'],
            'estado' => ['nullable', Rule::in(['activa', 'inactiva'])],
        ]);
        $consulta = Categoria::query();
        ListSearch::apply($consulta, $filtros, [
            'nombre' => 'nombre',
            'descripcion' => 'descripcion',
        ], 'id_categoria');

        if (filled($filtros['estado'] ?? null)) {
            $consulta->where('activa', $filtros['estado'] === 'activa');
        }

        if ($request->has('draw')) {
            return DataTableResponse::make($consulta, $request,
                ['id_categoria', 'nombre', 'descripcion'],
                ['id_categoria', 'nombre', 'descripcion', 'activa'],
                function (Categoria $categoria): array {
                    $user = auth()->user();
                    $actions = '<div class="flex justify-end gap-2">';
                    if ($user?->can('editar categorias')) {
                        $actions .= DataTableActions::link(route('categorias.edit', $categoria->id_categoria), 'pencil', 'Editar categoría');
                    }
                    if ($user?->can('eliminar categorias')) {
                        $actions .= DataTableActions::delete(route('categorias.destroy', $categoria->id_categoria), 'Eliminar categoría', '¿Estás seguro de eliminar esta categoría?');
                    }
                    return [$categoria->id_categoria, e($categoria->nombre), e($categoria->descripcion ?: 'Sin descripción'), $categoria->activa ? 'Activa' : 'Inactiva', $actions.'</div>'];
                }
            );
        }


        $categorias = $consulta->orderBy('nombre')->paginate(15)->withQueryString();
        $hayFiltros = collect($filtros)->except('buscar_por')->contains(fn ($valor): bool => filled($valor));

        return view('categorias.index', compact('categorias', 'filtros', 'hayFiltros'));
    }

    /**
     * Mostrar el formulario para crear un recurso.
     */
    public function create()
    {
        return view('categorias.create');
    }

    /**
     * Guardar un recurso recién creado.
     */
    public function store(Request $request)
    {
        Categoria::create([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'activa' => $request->activa,
        ]);
        return redirect()
         ->route('categorias.index')
         ->with('success', 'Categoria creada exitosamente.');
    }

    /**
     * Mostrar el recurso indicado.
     */
    public function show(string $id)
    {
        
    }

    /**
     * Mostrar el formulario para editar el recurso indicado.
     */
    public function edit(string $id)
    {
        $categoria = Categoria::findOrFail($id);
        return view('categorias.edit', compact('categoria'));
    }

    /**
     * Actualizar el recurso indicado.
     */
    public function update(Request $request, string $id)
    {
        $categoria = Categoria::findOrFail($id);
        $categoria->update([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'activa' => $request->activa,
        ]);
        return redirect()->route('categorias.index')
        ->with('success', 'Categoria actualizada exitosamente.');
    }

    /**
     * Eliminar el recurso indicado.
     */
    public function destroy(string $id)
    {
        Categoria::destroy($id);
        return redirect()
        ->route('categorias.index')
        ->with('success', 'Categoria eliminada exitosamente.');
    }
}
