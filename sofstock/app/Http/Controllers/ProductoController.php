<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Proveedores;
use App\Services\ProductoService;
use App\Support\ListSearch;
use App\Support\DataTableResponse;
use App\Support\DataTableActions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductoController extends Controller
{
    public function __construct(private ProductoService $productoService) {}

    /**
     * Mostrar el listado de recursos.
     */
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'buscar_por' => ['nullable', 'string', 'max:50'],
            'categoria' => ['nullable', 'integer', 'exists:categorias,id_categoria'],
            'estado' => ['nullable', Rule::in(['activo', 'inactivo'])],
        ]);
        $consulta = Producto::query()
            ->with('categoria')
            ->withSum(['lotes as cantidad_comprada' => fn ($query) => $query->where('tipo', 'compra')], 'cantidad_ingresada')
            ->withSum('mermas as cantidad_danada', 'cantidad');
        ListSearch::apply($consulta, $filtros, [
            'nombre' => 'nombre',
            'marca' => 'marca',
            'descripcion' => 'descripcion',
        ]);
        if (filled($filtros['categoria'] ?? null)) {
            $consulta->where('id_categoria', $filtros['categoria']);
        }
        if (filled($filtros['estado'] ?? null)) {
            $consulta->where('activo', $filtros['estado'] === 'activo');
        }

        if ($request->has('draw')) {
            return DataTableResponse::make(
                $consulta,
                $request,
                ['id', 'nombre', 'marca', 'descripcion', 'stock_actual', 'precio_compra'],
                ['id', 'nombre', 'cantidad_comprada', 'cantidad_danada', 'stock_actual', 'precio_compra', 'activo'],
                function (Producto $producto): array {
                    $user = auth()->user();
                    $actions = '<div class="flex justify-end gap-2">';
                    if ($user?->can('ver productos')) {
                        $actions .= DataTableActions::link(route('productos.show', $producto->id), 'eye', 'Ver producto');
                    }
                    if ($user?->can('editar productos')) {
                        $actions .= DataTableActions::link(route('productos.edit', $producto->id), 'pencil', 'Editar producto');
                    }
                    if ($user?->can('eliminar productos')) {
                        $actions .= DataTableActions::delete(route('productos.destroy', $producto->id), 'Eliminar producto', '¿Estás seguro de que deseas eliminar este producto?');
                    }
                    $actions .= '</div>';

                    return [
                        $producto->id,
                        e($producto->nombre),
                        number_format((float) ($producto->cantidad_comprada ?? 0), 0, ',', '.'),
                        number_format((float) ($producto->cantidad_danada ?? 0), 0, ',', '.'),
                        number_format((float) $producto->stock_actual, 0, ',', '.').' '.e($producto->unidad_base),
                        '$'.number_format((float) ($producto->precio_compra ?? 0), 2, ',', '.'),
                        '<span class="rounded-full px-2 py-1">'.e($producto->estado).'</span>',
                        $actions,
                    ];
                }
            );
        }


        $productos = $consulta->orderBy('nombre')->paginate(15)->withQueryString();
        $hayFiltros = collect($filtros)->except('buscar_por')->contains(fn ($valor): bool => filled($valor));

        $categoriasFiltro = Categoria::query()->orderBy('nombre')->get(['id_categoria', 'nombre']);
        return view('productos.index', compact('productos', 'filtros', 'hayFiltros', 'categoriasFiltro'));
    }

    /**
     * Mostrar el formulario para crear un recurso.
     */
    public function create()
    {
        $categorias = Categoria::where('activa', true)->get();
        $proveedores = Proveedores::orderBy('razon_social')->get();
        return view('productos.create', compact('categorias', 'proveedores'));
    }

    /**
     * Guardar un recurso recién creado.
     */
    public function store(Request $request)
    {
        $this->productoService->guardar($this->validarProducto($request, true));

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto creado exitosamente.');
    }

    /**
     * Mostrar el recurso indicado.
     */
    public function show(string $id): View
    {
        $producto = Producto::query()
            ->with([
                'categoria',
                'proveedor',
                'lotes' => fn ($query) => $query->withSum('mermas as cantidad_danada', 'cantidad')
                    ->orderByDesc('fecha_compra')
                    ->orderByDesc('id'),
            ])
            ->withSum(['lotes as cantidad_comprada' => fn ($query) => $query->where('tipo', 'compra')], 'cantidad_ingresada')
            ->withSum('mermas as cantidad_danada', 'cantidad')
            ->findOrFail($id);

        return view('productos.show', compact('producto'));
    }

    public function pdf(string $id)
    {
        $producto = Producto::query()
            ->with([
                'categoria',
                'proveedor',
                'lotes' => fn ($query) => $query->withSum('mermas as cantidad_danada', 'cantidad')
                    ->orderBy('fecha_compra')
                    ->orderBy('id'),
            ])
            ->withSum(['lotes as cantidad_comprada' => fn ($query) => $query->where('tipo', 'compra')], 'cantidad_ingresada')
            ->withSum('mermas as cantidad_danada', 'cantidad')
            ->findOrFail($id);

        return view('productos.pdf', compact('producto'));
    }

    /**
     * Mostrar el formulario para editar el recurso indicado.
     */
    public function edit(string $id)
    {
        $producto = Producto::query()
            ->with([
                'lotes' => fn ($query) => $query->withSum('mermas as cantidad_danada', 'cantidad')
                    ->orderByDesc('fecha_compra')
                    ->orderByDesc('id'),
            ])
            ->withSum(['lotes as cantidad_comprada' => fn ($query) => $query->where('tipo', 'compra')], 'cantidad_ingresada')
            ->withSum('mermas as cantidad_danada', 'cantidad')
            ->findOrFail($id);
        $categorias = Categoria::where('activa', true)->get();
        $proveedores = Proveedores::orderBy('razon_social')->get();
        return view('productos.edit', compact('producto', 'categorias', 'proveedores'));
    }

    /**
     * Actualizar el recurso indicado.
     */
    public function update(Request $request, string $id)
    {
        $this->productoService->actualizar($id, $this->validarProducto($request, false));

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto actualizado correctamente.');
    }

    /**
     * Eliminar el recurso indicado.
     */
    public function destroy(string $id)
    {
        $this->productoService->eliminar($id);

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto eliminado exitosamente.');
    }

    private function validarProducto(Request $request, bool $esCreacion): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'marca' => ['nullable', 'string', 'max:100'],
            'id_categoria' => ['required', 'integer', 'exists:categorias,id_categoria'],
            'id_proveedor' => ['nullable', 'integer', 'exists:proveedores,id_proveedor'],
            'stock_minimo' => ['sometimes', 'numeric', 'min:0'],
            'precio_base' => ['required', 'numeric', 'min:0'],
            'precio_compra' => ['required', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
            'cantidad_comprada' => [
                Rule::requiredIf($esCreacion),
                'nullable',
                'integer',
                'min:0',
            ],
            'fecha_caducidad' => [
                Rule::requiredIf($esCreacion && (int) $request->input('cantidad_comprada', 0) > 0),
                'nullable',
                'date',
            ],
            'nueva_compra' => [
                Rule::prohibitedIf($esCreacion),
                'nullable',
                'integer',
                'min:0',
            ],
            'fecha_caducidad_compra' => [
                Rule::prohibitedIf($esCreacion),
                Rule::requiredIf(! $esCreacion && (int) $request->input('nueva_compra', 0) > 0),
                'nullable',
                'date',
            ],
        ]);
    }
}
