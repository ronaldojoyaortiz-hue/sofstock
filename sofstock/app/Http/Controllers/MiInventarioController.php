<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use Illuminate\Http\Request;

class MiInventarioController extends Controller
{
    public function index(Request $request)
    {
        $contratos = Contrato::query()
            ->where('id_arrendatario', $request->user()->getKey())
            ->where('tipo_contrato', 'Arrendamiento')
            ->with([
                'inmueble',
                'inventarios' => fn ($query) => $query->with('espacio')->orderBy('nombre'),
            ])
            ->orderByDesc('fecha_inicio')
            ->get();

        return view('inventario-arrendamiento.mi-inventario', compact('contratos'));
    }
}
