<?php

namespace App\Http\Controllers;

use App\Models\LoteProducto;
use App\Support\DataTableResponse;
use App\Support\DataTableActions;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlertaCaducidadController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'buscar_por' => ['nullable', 'string', 'max:50'],
            'buscar_vencidos' => ['nullable', 'string', 'max:100'],
            'buscar_por_vencidos' => ['nullable', 'string', 'max:50'],
            'buscar_por_vencer' => ['nullable', 'string', 'max:100'],
            'buscar_por_vencer_por' => ['nullable', 'string', 'max:50'],
        ]);

        $hoy = today();
        $limite = $hoy->copy()->addDays(30);
        $vencidos = $this->consultaLotes($hoy, null, '<', [
            'buscar' => $filtros['buscar_vencidos'] ?? $filtros['buscar'] ?? null,
            'buscar_por' => $filtros['buscar_por_vencidos'] ?? $filtros['buscar_por'] ?? 'todos',
        ]);
        $porVencer = $this->consultaLotes($hoy, $limite, '<=', [
            'buscar' => $filtros['buscar_por_vencer'] ?? null,
            'buscar_por' => $filtros['buscar_por_vencer_por'] ?? 'todos',
        ], true);

        if ($request->has('draw')) {
            $tabla = $request->input('tabla');
            if (! in_array($tabla, ['vencidos', 'por_vencer'], true)) {
                return response()->json(['draw' => max(0, (int) $request->input('draw', 0)), 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
            }
            $query = $tabla === 'vencidos' ? $vencidos : $porVencer;
            $busqueda = function ($builder, string $term): void {
                $like = '%'.$term.'%';
                $builder->where(function ($conditions) use ($like): void {
                    $conditions->whereHas('producto', fn ($product) => $product->where('nombre', 'like', $like))
                        ->orWhereHas('proveedor', fn ($provider) => $provider->where('razon_social', 'like', $like))
                        ->orWhereHas('producto.categoria', fn ($category) => $category->where('nombre', 'like', $like))
                        ->orWhereDate('fecha_caducidad', 'like', $like)
                        ->orWhereRaw("DATE_FORMAT(fecha_caducidad, '%d/%m/%Y') LIKE ?", [$like]);
                });
            };

            return DataTableResponse::make($query, $request, [], [
                0 => fn ($builder, $direction) => $builder->orderBy(\App\Models\Producto::query()->select('nombre')->whereColumn('productos.id', 'lotes_productos.id_producto'), $direction),
                1 => 'cantidad_ingresada',
                2 => 'cantidad_disponible',
                3 => 'cantidad_danada',
                4 => 'fecha_caducidad',
            ], function (LoteProducto $lote): array {
                $actions = '';
                if ($lote->producto && auth()->user()?->can('ver productos')) {
                    $actions .= DataTableActions::link(route('productos.pdf', $lote->id_producto), 'eye', 'Ver producto en PDF');
                }
                if ($lote->producto && auth()->user()?->can('eliminar productos')) {
                    $actions .= DataTableActions::delete(route('productos.destroy', $lote->id_producto), 'Eliminar producto', '¿Estás seguro de que deseas eliminar este producto?');
                }
                return [e($lote->producto?->nombre ?? 'Producto eliminado'), $lote->tipo === 'compra' ? number_format((float) $lote->cantidad_ingresada, 2, ',', '.') : '—', number_format((float) $lote->cantidad_disponible, 2, ',', '.').' '.e($lote->producto?->unidad_base ?? ''), number_format((float) ($lote->cantidad_danada ?? 0), 2, ',', '.').' '.e($lote->producto?->unidad_base ?? ''), $lote->fecha_caducidad?->format('d/m/Y') ?? '', $actions];
            }, $busqueda);
        }
        $datos = [
            'productosVencidos' => (clone $vencidos)->paginate(10, ['*'], 'vencidos_page')->withQueryString(),
            'productosPorVencer' => (clone $porVencer)->paginate(10, ['*'], 'por_vencer_page')->withQueryString(),
            'totalVencidos' => (clone $vencidos)->count(),
            'totalPorVencer' => (clone $porVencer)->count(),
            'limite' => $limite,
            'filtros' => $filtros,
            'hayFiltros' => collect($filtros)->contains(fn ($valor): bool => filled($valor)),
        ];

        return view('alertas.caducidad', $datos);
    }

    public function pdf()
    {
        $datos = $this->datosCaducidad() + [
            'generadoEn' => now(),
        ];

        return Pdf::loadView('alertas.caducidad-pdf', $datos)
            ->setPaper('a4', 'landscape')
            ->stream('Informe-caducidad-' . now()->format('Ymd') . '.pdf');
    }

    private function datosCaducidad(): array
    {
        $hoy = today();
        $limite = $hoy->copy()->addDays(30);

        return [
            'productosVencidos' => LoteProducto::query()
                ->with(['producto.categoria', 'proveedor'])
                ->withSum('mermas as cantidad_danada', 'cantidad')
                ->whereNotNull('fecha_caducidad')
                ->whereDate('fecha_caducidad', '<', $hoy)
                ->where('cantidad_disponible', '>', 0)
                ->orderBy('fecha_caducidad')
                ->get(),
            'productosPorVencer' => LoteProducto::query()
                ->with(['producto.categoria', 'proveedor'])
                ->withSum('mermas as cantidad_danada', 'cantidad')
                ->whereNotNull('fecha_caducidad')
                ->whereDate('fecha_caducidad', '>=', $hoy)
                ->whereDate('fecha_caducidad', '<=', $limite)
                ->where('cantidad_disponible', '>', 0)
                ->orderBy('fecha_caducidad')
                ->get(),
            'limite' => $limite,
        ];
    }

    private function consultaLotes($hoy, $limite, string $comparador, array $filtro, bool $porVencer = false)
    {
        $query = LoteProducto::query()
            ->with(['producto.categoria', 'proveedor'])
            ->withSum('mermas as cantidad_danada', 'cantidad')
            ->whereNotNull('fecha_caducidad')
            ->where('cantidad_disponible', '>', 0)
            ->orderBy('fecha_caducidad');

        if ($porVencer) {
            $query->whereDate('fecha_caducidad', '>=', $hoy)
                ->whereDate('fecha_caducidad', $comparador, $limite);
        } else {
            $query->whereDate('fecha_caducidad', $comparador, $hoy);
        }

        $term = trim((string) ($filtro['buscar'] ?? ''));
        if ($term === '') {
            return $query;
        }

        $criterion = $filtro['buscar_por'] ?? 'todos';
        if (! in_array($criterion, ['todos', 'producto', 'proveedor', 'categoria', 'fecha'], true)) {
            $criterion = 'todos';
        }
        $like = '%'.$term.'%';
        $query->where(function ($conditions) use ($criterion, $like, $term): void {
            if ($criterion === 'todos' || $criterion === 'producto') {
                $conditions->orWhereHas('producto', fn ($product) => $product->where('nombre', 'like', $like));
            }
            if ($criterion === 'todos' || $criterion === 'proveedor') {
                $conditions->orWhereHas('proveedor', fn ($provider) => $provider->where('razon_social', 'like', $like));
            }
            if ($criterion === 'todos' || $criterion === 'categoria') {
                $conditions->orWhereHas('producto.categoria', fn ($category) => $category->where('nombre', 'like', $like));
            }
            if ($criterion === 'todos' || $criterion === 'fecha') {
                $conditions->orWhereDate('fecha_caducidad', 'like', $like);
                $conditions->orWhereRaw("DATE_FORMAT(fecha_caducidad, '%d/%m/%Y') LIKE ?", [$like]);
            }
        });

        return $query;
    }

}
