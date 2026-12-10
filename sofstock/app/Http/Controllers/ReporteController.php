<?php

namespace App\Http\Controllers;

use App\Models\CambioPresupuesto;
use App\Models\EgresoMensual;
use App\Models\Facturas;
use App\Models\MermaProducto;
use App\Models\Producto;
use App\Models\PresupuestoMensual;
use App\Models\ReporteGenerado;
use App\Support\DataTableResponse;
use App\Support\DataTableActions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', Rule::in(['diario', 'semanal', 'mensual', 'anual', 'personalizado'])],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);
        $tablasFinancierasListas = Schema::hasTable('presupuestos_mensuales')
            && Schema::hasTable('historial_presupuestos')
            && Schema::hasTable('egresos_mensuales')
            && Schema::hasColumn('egresos_mensuales', 'id_producto')
            && Schema::hasColumn('egresos_mensuales', 'id_proveedor')
            && Schema::hasTable('mermas_productos')
            && Schema::hasTable('reportes_generados');

        $tieneReportesGenerados = Schema::hasTable('reportes_generados');
        $reportes = $this->consultaReportes($filtros);

        if ($request->has('draw')) {
            if (! $reportes instanceof Builder) {
                return response()->json([
                    'draw' => max(0, (int) $request->input('draw', 0)),
                    'recordsTotal' => 0,
                    'recordsFiltered' => 0,
                    'data' => [],
                ]);
            }

            return DataTableResponse::make($reportes, $request,
                ['id', 'tipo_reporte'],
                [0 => 'id', 1 => 'created_at', 2 => 'tipo_reporte'],
                function (ReporteGenerado $reporte): array {
                    $usuario = auth()->user();
                    $actions = '<div class="flex justify-end gap-2">'.DataTableActions::link(route('reports.pdf', $reporte), 'eye', 'Ver reporte');
                    if ($usuario?->esAdministrador() || $usuario?->can('eliminar reportes')) {
                        $actions .= DataTableActions::delete(route('reports.destroy', $reporte), 'Eliminar reporte', '¿Eliminar este reporte guardado?');
                    }
                    return [$reporte->id, $reporte->created_at?->format('d/m/Y H:i') ?? '', e(ucfirst($reporte->tipo_reporte)), $actions.'</div>'];
                }
            );
        }

        return view('reportes.index', [
            'tablasFinancierasListas' => $tablasFinancierasListas,
            'tieneReportesGenerados' => $tieneReportesGenerados,
            'reportes' => $reportes instanceof Builder ? $reportes->latest()->paginate(10)->withQueryString() : $reportes,
            'filtros' => $filtros,
            'hayFiltros' => collect($filtros)->contains(fn ($valor): bool => filled($valor)),
            'productos' => Producto::query()->where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'stock_actual', 'precio_base', 'id_proveedor']),
            'fechaPredeterminada' => now()->toDateString(),
        ]);
    }

    private function consultaReportes(array $filtros): Builder|Collection
    {
        if (! Schema::hasTable('reportes_generados')) {
            return collect();
        }

        $consulta = ReporteGenerado::query();

        if (filled($filtros['buscar'] ?? null)) {
            $id = trim($filtros['buscar']);

            if (! ctype_digit($id)) {
                throw ValidationException::withMessages([
                    'buscar' => 'Escribe un número válido para buscar por ID.',
                ]);
            }

            $consulta->whereKey((int) $id);
        }

        if (filled($filtros['tipo'] ?? null)) {
            $consulta->where('tipo_reporte', $filtros['tipo']);
        }

        if (filled($filtros['desde'] ?? null)) {
            $consulta->whereDate('created_at', '>=', $filtros['desde']);
        }

        if (filled($filtros['hasta'] ?? null)) {
            $consulta->whereDate('created_at', '<=', $filtros['hasta']);
        }

        return $consulta;
    }

    public function generar(Request $request): RedirectResponse
    {
        $filtros = $this->validarFiltros($request);
        $rango = $this->construirRango($filtros);

        if (! $this->tablasFinancierasDisponibles()) {
            return redirect()->route('reports.index')->with('error', 'No se puede guardar el reporte todavía. Aplica las migraciones pendientes de SofStock y vuelve a intentarlo.');
        }

        $desde = $rango['desde']->toDateString();
        $hasta = $rango['hasta']->toDateString();

        $reporte = ReporteGenerado::query()->create([
            'tipo_reporte' => $rango['periodo'],
            'fecha_desde' => $desde,
            'fecha_hasta' => $hasta,
            'id_usuario' => $request->user()->getAuthIdentifier(),
            'datos' => $this->datosReporte($rango),
        ]);

        return redirect()->route('reports.pdf', $reporte)
            ->with('success', 'El reporte quedó guardado.');
    }

    public function pdf(ReporteGenerado $reporte): View
    {
        $reporte->loadMissing('usuario');

        return view('reportes.pdf', compact('reporte'));
    }

    public function eliminar(ReporteGenerado $reporte): RedirectResponse
    {
        $reporte->delete();

        return redirect()->route('reports.index')->with('success', 'El reporte se eliminó correctamente.');
    }

    private function tablasFinancierasDisponibles(): bool
    {
        return Schema::hasTable('presupuestos_mensuales')
            && Schema::hasTable('historial_presupuestos')
            && Schema::hasTable('egresos_mensuales')
            && Schema::hasColumn('egresos_mensuales', 'id_producto')
            && Schema::hasColumn('egresos_mensuales', 'id_proveedor')
            && Schema::hasTable('mermas_productos')
            && Schema::hasTable('reportes_generados');
    }

    private function datosReporte(array $rango): array
    {
        $desde = $rango['desde']->toDateString();
        $hasta = $rango['hasta']->toDateString();
        $facturas = Facturas::query()
            ->where('estado', 'pagada')
            ->whereBetween('fecha', [$desde, $hasta])
            ->orderBy('fecha')
            ->get(['id_factura', 'numero', 'cliente_nombre', 'fecha', 'total']);
        $egresos = EgresoMensual::query()
            ->with(['producto:id,nombre', 'proveedor:id_proveedor,razon_social'])
            ->whereBetween('fecha', [$desde, $hasta])
            ->orderBy('fecha')
            ->get();
        $mermas = MermaProducto::query()
            ->with('producto')
            ->whereBetween('fecha', [$desde, $hasta])
            ->orderBy('fecha')
            ->get();

        $ingresos = (float) $facturas->sum('total');
        $inversiones = 0.0;
        $otrosGastos = (float) $egresos->sum('monto');
        $perdidaProductos = (float) $mermas->sum('valor_perdida');
        $presupuesto = $rango['periodo'] === 'mensual'
            ? PresupuestoMensual::query()->whereDate('mes', $rango['desde']->copy()->startOfMonth()->toDateString())->first()
            : null;

        return [
            'etiqueta' => $rango['etiqueta'],
            'resumen' => [
                'presupuesto_inicial' => $presupuesto?->presupuesto_inicial,
                'ingresos' => $ingresos,
                'inversiones' => $inversiones,
                'gastos' => $otrosGastos,
                'otros_gastos' => $otrosGastos,
                'perdida_productos' => $perdidaProductos,
                'resultado' => $ingresos - $inversiones - $otrosGastos - $perdidaProductos,
                'presupuesto_final' => $presupuesto
                    ? (float) $presupuesto->presupuesto_inicial + $ingresos - $inversiones - $otrosGastos
                    : null,
            ],
            'facturas' => $facturas->map(fn ($factura) => [
                'numero' => $factura->numero,
                'cliente' => $factura->cliente_nombre,
                'fecha' => $factura->fecha->format('Y-m-d'),
                'total' => (float) $factura->total,
            ])->values()->all(),
            'movimientos' => $egresos->map(fn (EgresoMensual $egreso) => [
                'tipo' => 'gasto',
                'producto' => $egreso->producto?->nombre,
                'proveedor' => $egreso->proveedor?->razon_social,
                'descripcion' => $egreso->descripcion,
                'fecha' => $egreso->fecha->format('Y-m-d'),
                'monto' => (float) $egreso->monto,
            ])->values()->all(),
            'mermas' => $mermas->map(fn (MermaProducto $merma) => [
                'producto' => $merma->producto?->nombre ?? 'Producto eliminado',
                'cantidad' => (float) $merma->cantidad,
                'motivo' => $merma->motivo,
                'fecha' => $merma->fecha->format('Y-m-d'),
                'valor_perdida' => (float) $merma->valor_perdida,
            ])->values()->all(),
        ];
    }

    public function descargar(Request $request): StreamedResponse
    {
        $filtros = $this->validarFiltros($request);
        $rango = $this->construirRango($filtros);
        $desde = $rango['desde']->toDateString();
        $hasta = $rango['hasta']->toDateString();
        $facturas = Facturas::query()
            ->where('estado', 'pagada')
            ->whereBetween('fecha', [$desde, $hasta])
            ->orderBy('fecha')
            ->get(['numero', 'cliente_nombre', 'fecha', 'total']);
        $ingresos = (float) $facturas->sum('total');
        $tablasFinancierasListas = Schema::hasTable('presupuestos_mensuales')
            && Schema::hasTable('historial_presupuestos')
            && Schema::hasTable('egresos_mensuales')
            && Schema::hasColumn('egresos_mensuales', 'id_producto')
            && Schema::hasColumn('egresos_mensuales', 'id_proveedor')
            && Schema::hasTable('mermas_productos');
        $egresos = $tablasFinancierasListas
            ? EgresoMensual::query()->with(['producto:id,nombre', 'proveedor:id_proveedor,razon_social'])->whereBetween('fecha', [$desde, $hasta])->get()
            : collect();
        $mermas = $tablasFinancierasListas
            ? MermaProducto::query()->whereBetween('fecha', [$desde, $hasta])->get()
            : collect();
        $inversiones = 0.0;
        $otrosGastos = (float) $egresos->sum('monto');
        $perdidaProductos = (float) $mermas->sum('valor_perdida');
        $periodoMensual = $rango['periodo'] === 'mensual';
        $presupuesto = $periodoMensual && $tablasFinancierasListas
            ? PresupuestoMensual::query()->whereDate('mes', Carbon::parse($desde)->startOfMonth()->toDateString())->first()
            : null;

        return response()->streamDownload(function () use (
            $facturas,
            $rango,
            $tablasFinancierasListas,
            $ingresos,
            $inversiones,
            $otrosGastos,
            $perdidaProductos,
            $periodoMensual,
            $presupuesto,
            $egresos,
            $mermas
        ): void {
            $archivo = fopen('php://output', 'w');
            fwrite($archivo, "\xEF\xBB\xBF");
            fputcsv($archivo, ['Reporte de rentabilidad', $rango['etiqueta']], ';');
            fputcsv($archivo, ['Desde', $rango['desde']->format('d/m/Y')], ';');
            fputcsv($archivo, ['Hasta', $rango['hasta']->format('d/m/Y')], ';');
            fputcsv($archivo, [], ';');
            fputcsv($archivo, ['Resumen', 'Valor'], ';');
            fputcsv($archivo, ['Ingresos por ventas pagadas', number_format($ingresos, 2, '.', '')], ';');

            if ($tablasFinancierasListas) {
                fputcsv($archivo, ['Gastos y compras a proveedores', number_format($otrosGastos, 2, '.', '')], ';');
                fputcsv($archivo, ['Pérdida por mermas de productos', number_format($perdidaProductos, 2, '.', '')], ';');
                fputcsv($archivo, ['Ganancia / pérdida', number_format($ingresos - $inversiones - $otrosGastos - $perdidaProductos, 2, '.', '')], ';');
                if ($periodoMensual && $presupuesto) {
                    fputcsv($archivo, ['Presupuesto inicial', number_format((float) $presupuesto->presupuesto_inicial, 2, '.', '')], ';');
                    fputcsv($archivo, ['Presupuesto final', number_format((float) $presupuesto->presupuesto_inicial + $ingresos - $inversiones - $otrosGastos, 2, '.', '')], ';');
                }
            } else {
                fputcsv($archivo, ['Gastos, compras y pérdidas', 'Requieren aplicar las migraciones pendientes'], ';');
            }

            fputcsv($archivo, [], ';');
            fputcsv($archivo, ['Gastos y compras a proveedores', 'Producto', 'Proveedor', 'Detalle', 'Fecha', 'Monto'], ';');
            foreach ($egresos as $egreso) {
                fputcsv($archivo, [
                    'Gasto',
                    $egreso->producto?->nombre ?? '',
                    $egreso->proveedor?->razon_social ?? '',
                    $egreso->descripcion,
                    $egreso->fecha->format('d/m/Y'),
                    number_format((float) $egreso->monto, 2, '.', ''),
                ], ';');
            }
            fputcsv($archivo, [], ';');
            fputcsv($archivo, ['Mermas de productos', 'Cantidad', 'Motivo', 'Fecha', 'Valor perdido'], ';');
            foreach ($mermas as $merma) {
                fputcsv($archivo, [
                    $merma->producto?->nombre ?? 'Producto eliminado',
                    number_format((float) $merma->cantidad, 2, '.', ''),
                    $merma->motivo,
                    $merma->fecha->format('d/m/Y'),
                    number_format((float) $merma->valor_perdida, 2, '.', ''),
                ], ';');
            }
            fputcsv($archivo, [], ';');
            fputcsv($archivo, ['Facturas pagadas', 'Cliente', 'Fecha', 'Total'], ';');
            foreach ($facturas as $factura) {
                fputcsv($archivo, [$factura->numero, $factura->cliente_nombre, $factura->fecha, number_format((float) $factura->total, 2, '.', '')], ';');
            }
            fclose($archivo);
        }, "reporte-{$rango['periodo']}-{$desde}-{$hasta}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function guardarPresupuesto(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'mes' => ['required', 'date_format:Y-m'],
            'presupuesto_inicial' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
        ]);
        $mes = Carbon::createFromFormat('Y-m', $datos['mes'])->startOfMonth();

        $presupuesto = PresupuestoMensual::query()->whereDate('mes', $mes->toDateString())->first();
        $nuevoPresupuesto = (float) $datos['presupuesto_inicial'];

        if ($presupuesto === null || round((float) $presupuesto->presupuesto_inicial, 2) !== round($nuevoPresupuesto, 2)) {
            CambioPresupuesto::query()->create([
                'mes' => $mes->toDateString(),
                'presupuesto_anterior' => $presupuesto?->presupuesto_inicial,
                'presupuesto_nuevo' => $nuevoPresupuesto,
                'id_usuario' => $request->user()->getAuthIdentifier(),
            ]);
        }

        PresupuestoMensual::query()->updateOrCreate(
            ['mes' => $mes->toDateString()],
            ['presupuesto_inicial' => $nuevoPresupuesto]
        );

        return redirect()->route('reports.index', [
            'periodo' => 'mensual',
            'referencia' => $datos['mes'] . '-01',
        ])
            ->with('success', 'El presupuesto inicial del mes se guardó correctamente.');
    }

    public function eliminarEgreso(Request $request, EgresoMensual $egreso): RedirectResponse
    {
        $filtros = $this->validarFiltros($request);
        $egreso->delete();

        return redirect()->route('reports.index', $filtros)
            ->with('success', 'El movimiento se eliminó correctamente.');
    }

    public function guardarMerma(Request $request): RedirectResponse
    {
        if (! Schema::hasTable('mermas_productos')) {
            return redirect()->route('reports.index')->with('error', 'Aplica primero las migraciones de SofStock para registrar productos dañados.');
        }

        $datos = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'id_producto' => ['required', 'integer', 'exists:productos,id'],
            'cantidad' => ['required', 'integer', 'min:1'],
            'motivo' => ['required', 'string', 'max:180'],
        ]);

        DB::transaction(function () use ($datos): void {
            $producto = Producto::query()->whereKey($datos['id_producto'])->lockForUpdate()->firstOrFail();
            $stockActual = (float) $producto->getRawOriginal('stock_actual');
            $cantidad = (float) $datos['cantidad'];
            $lotes = $producto->lotes()
                ->where('cantidad_disponible', '>', 0)
                ->orderByRaw('fecha_caducidad IS NULL')
                ->orderBy('fecha_caducidad')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $cantidadDisponibleEnLotes = (float) $lotes->sum('cantidad_disponible');

            if ($cantidad > $stockActual || $cantidad > $cantidadDisponibleEnLotes) {
                throw ValidationException::withMessages([
                    'cantidad' => "La cantidad supera el disponible registrado ({$cantidadDisponibleEnLotes}).",
                ]);
            }

            $valorPerdida = round((float) $producto->precio_base * $cantidad, 2);
            if ($valorPerdida > 999999999999.99) {
                throw ValidationException::withMessages([
                    'cantidad' => 'El valor calculado de la pérdida supera el máximo permitido.',
                ]);
            }

            $pendiente = $cantidad;
            foreach ($lotes as $lote) {
                if ($pendiente <= 0) {
                    break;
                }

                $cantidadLote = min((float) $lote->cantidad_disponible, $pendiente);
                $lote->decrement('cantidad_disponible', $cantidadLote);
                MermaProducto::query()->create([
                    'id_producto' => $producto->getKey(),
                    'id_lote' => $lote->getKey(),
                    'fecha' => $datos['fecha'],
                    'cantidad' => $cantidadLote,
                    'valor_perdida' => round((float) $producto->precio_base * $cantidadLote, 2),
                    'motivo' => $datos['motivo'],
                ]);
                $pendiente -= $cantidadLote;
            }

            $producto->decrement('stock_actual', $cantidad);
        });

        return redirect()->route('reports.index')
            ->with('success', 'La merma se registró y se descontó del stock.');
    }

    private function validarFiltros(Request $request): array
    {
        return $request->validate([
            'periodo' => ['nullable', 'in:diario,semanal,mensual,anual,personalizado'],
            'referencia' => ['nullable', 'required_if:periodo,diario,semanal', 'date'],
            'mes' => ['nullable', 'required_if:periodo,mensual', 'date_format:Y-m'],
            'anio' => ['nullable', 'required_if:periodo,anual', 'integer', 'digits:4', 'min:2000', 'max:' . now()->year],
            'fecha_desde' => ['nullable', 'required_if:periodo,personalizado', 'date'],
            'fecha_hasta' => ['nullable', 'required_if:periodo,personalizado', 'date', 'after_or_equal:fecha_desde'],
        ]);
    }

    private function construirRango(array $filtros): array
    {
        $tipo = $filtros['periodo'] ?? 'mensual';
        $referencia = Carbon::parse($filtros['referencia'] ?? now()->toDateString());

        [$desde, $hasta, $etiqueta] = match ($tipo) {
            'diario' => [$referencia->copy()->startOfDay(), $referencia->copy()->endOfDay(), 'Diario'],
            'semanal' => [$referencia->copy()->startOfWeek(Carbon::MONDAY), $referencia->copy()->endOfWeek(Carbon::SUNDAY), 'Semanal'],
            'mensual' => [Carbon::createFromFormat('Y-m', $filtros['mes'] ?? now()->format('Y-m'))->startOfMonth(), Carbon::createFromFormat('Y-m', $filtros['mes'] ?? now()->format('Y-m'))->endOfMonth(), 'Mensual'],
            'anual' => [Carbon::createFromDate((int) ($filtros['anio'] ?? now()->year), 1, 1)->startOfDay(), Carbon::createFromDate((int) ($filtros['anio'] ?? now()->year), 12, 31)->endOfDay(), 'Anual'],
            'personalizado' => [Carbon::parse($filtros['fecha_desde'])->startOfDay(), Carbon::parse($filtros['fecha_hasta'])->endOfDay(), 'Personalizado'],
            default => [$referencia->copy()->startOfDay(), $referencia->copy()->endOfDay(), 'Diario'],
        };

        return [
            'desde' => $desde,
            'hasta' => $hasta,
            'periodo' => $tipo,
            'referencia' => $referencia->toDateString(),
            'etiqueta' => $etiqueta,
        ];
    }
}
