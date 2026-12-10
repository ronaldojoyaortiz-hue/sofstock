<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\EspacioInmueble;
use App\Models\Inmobiliario;
use App\Models\InventarioArrendamiento;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventarioArrendamientoController extends Controller
{
    public function storeEspacio(Request $request, int $inmueble)
    {
        $inmobiliario = Inmobiliario::findOrFail($inmueble);
        $datos = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('espacios_inmueble', 'nombre')->where('id_inmueble', $inmueble),
            ],
            'descripcion' => ['nullable', 'string'],
        ]);

        $inmobiliario->espacios()->create($datos);

        return redirect()
            ->route('inmuebles.show', $inmueble)
            ->with('success', 'Espacio registrado correctamente.');
    }

    public function index(int $inmueble, int $contrato)
    {
        $inmobiliario = Inmobiliario::findOrFail($inmueble);
        $contrato = $this->obtenerContratoArrendamiento($inmueble, $contrato);
        $espacios = $inmobiliario->espacios()->orderBy('nombre')->get();
        $inventarios = $contrato->inventarios()->with('espacio')->orderBy('nombre')->get();

        return view('inventario-arrendamiento.index', compact(
            'inmobiliario',
            'contrato',
            'espacios',
            'inventarios'
        ));
    }

    public function store(Request $request, int $inmueble, int $contrato)
    {
        $this->obtenerContratoArrendamiento($inmueble, $contrato);
        $datos = $request->validate($this->reglasInventario($inmueble));
        $datos['id_contrato'] = $contrato;

        InventarioArrendamiento::query()->create($datos);

        return redirect()
            ->route('inmuebles.contratos.inventario.index', [$inmueble, $contrato])
            ->with('success', 'Bien registrado en el inventario del contrato.');
    }

    public function update(Request $request, int $inmueble, int $contrato, int $inventario)
    {
        $contratoModelo = $this->obtenerContratoArrendamiento($inmueble, $contrato);
        $item = $contratoModelo->inventarios()
            ->where('id_inventario', $inventario)
            ->firstOrFail();
        $item->update($request->validate($this->reglasInventario($inmueble)));

        return redirect()
            ->route('inmuebles.contratos.inventario.index', [$inmueble, $contrato])
            ->with('success', 'Bien actualizado correctamente.');
    }

    private function obtenerContratoArrendamiento(int $inmueble, int $contrato): Contrato
    {
        $modelo = Contrato::query()
            ->where('id_inmueble', $inmueble)
            ->where('id_contrato', $contrato)
            ->firstOrFail();

        abort_unless($modelo->tipo_contrato === 'Arrendamiento', 404);

        return $modelo;
    }

    private function reglasInventario(int $inmueble): array
    {
        return [
            'id_espacio' => [
                'nullable',
                'integer',
                Rule::exists('espacios_inmueble', 'id_espacio')->where('id_inmueble', $inmueble),
            ],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'unidad' => ['nullable', 'string', 'max:30'],
            'estado' => ['required', Rule::in(['Bueno', 'Regular', 'Malo'])],
            'observaciones' => ['nullable', 'string'],
        ];
    }
}
