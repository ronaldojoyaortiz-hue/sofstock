<?php

namespace App\Http\Controllers;

use App\Services\FacturaService;
use App\Models\Facturas;
use App\Support\DataTableResponse;
use App\Support\DataTableActions;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class FacturaController extends Controller
{
    public function __construct(private FacturaService $facturaService)
    {
    }

    public function index(Request $request): View|JsonResponse
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'buscar_por' => ['nullable', 'string', 'max:50'],
            'estado' => ['nullable', Rule::in(['borrador', 'emitida', 'pagada', 'anulada'])],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);
        $consulta = $this->facturaService->consultaTodo($filtros);

        if ($request->has('draw')) {
            return DataTableResponse::make($consulta, $request,
                ['numero', 'cliente_nombre', 'cliente_documento'],
                ['numero', 'cliente_nombre', 'fecha', 'estado', 'total'],
                function (Facturas $factura): array {
                    $user = auth()->user();
                    $actions = '<div class="flex justify-end gap-2">';
                    if ($user?->can('ver facturas')) {
                        $actions .= DataTableActions::link(route('facturas.show', $factura->id_factura), 'eye', 'Ver factura');
                    }
                    if ($user?->can('eliminar facturas')) {
                        $actions .= DataTableActions::delete(route('detallefacturas.destroy', $factura->id_factura), 'Eliminar factura', '¿Eliminar esta factura? Esta acción no se puede deshacer.');
                    }
                    return [e($factura->numero), e($factura->cliente_nombre), $factura->fecha?->format('d/m/Y') ?? '', e($factura->estado), '$'.number_format((float) $factura->total, 2, ',', '.'), $actions.'</div>'];
                }
            );
        }

        $facturas = $consulta->paginate(15)->withQueryString();
        $hayFiltros = collect($filtros)->except('buscar_por')->contains(fn ($valor): bool => filled($valor));

        return view('facturas.index', [
            'facturas' => $facturas,
            'filtros' => $filtros,
            'hayFiltros' => $hayFiltros,
        ]);
    }

    public function show(int $factura)
    {
        $registro = $this->facturaService->buscar($factura);

        return view('detallefacturas.pdf-view', ['factura' => $registro]);
    }

    public function pdf(int $factura)
    {
        [$documento, $nombreArchivo] = $this->documentoPdf($factura);

        return $documento->stream($nombreArchivo);
    }

    public function download(int $factura)
    {
        [$documento, $nombreArchivo] = $this->documentoPdf($factura);

        return $documento->download($nombreArchivo);
    }

    private function documentoPdf(int $factura): array
    {
        $registro = $this->facturaService->buscar($factura);
        $registro->load('detalles.producto');
        $nombreArchivo = 'factura-'.$registro->id_factura.'.pdf';

        $documento = Pdf::loadView('detallefacturas.pdf', [
            'factura' => $registro,
        ])->setPaper('a4', 'portrait');

        return [$documento, $nombreArchivo];
    }

}
