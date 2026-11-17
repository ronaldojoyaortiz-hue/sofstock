<?php

namespace App\Services;

use App\Models\Notificacion;
use App\Models\Producto;
use App\Repositories\NotificacionRepository;
use App\Repositories\ProductoRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductoService
{
    public function __construct(
        private ProductoRepository $productoRepository,
        private NotificacionRepository $notificacionRepository
    ) {}

    public function listartodo()
    {
        return $this->productoRepository->listartodo();
    }

    public function guardar(array $datos)
    {
        return DB::transaction(function () use ($datos) {
            $producto = $this->productoRepository->guardar($datos);
            $this->notificarStockBajo($producto);

            return $producto;
        });
    }

    public function buscar($id)
    {
        return $this->productoRepository->buscar($id);
    }

    public function actualizar($id, array $datos)
    {
        return DB::transaction(function () use ($id, $datos) {
            $productoAnterior = $this->productoRepository->buscar($id);
            $estabaBajoMinimo = $this->estaBajoMinimo($productoAnterior);
            $producto = $this->productoRepository->actualizar($id, $datos);

            if (! $estabaBajoMinimo) {
                $this->notificarStockBajo($producto);
            }

            return $producto;
        });
    }

    public function eliminar($id)
    {
        return $this->productoRepository->eliminar($id);
    }

    private function notificarStockBajo(Producto $producto): void
    {
        if (! $this->estaBajoMinimo($producto)) {
            return;
        }

        $usuarios = \App\Models\Usuario::query()
            ->where('activo', true)
            ->get(['id']);
        $destinatarios = $usuarios
            ->filter(fn ($usuario): bool => $usuario->can('ver alertas_stock')
                && $usuario->can('acceder alertas_stock')
                && $usuario->can('acceder notificaciones')
                && $usuario->can('ver notificaciones'))
            ->pluck('id')
            ->all();

        if ($destinatarios === []) {
            return;
        }

        $this->notificacionRepository->crear([
            'usuario_emisor_id' => Auth::id(),
            'id_producto' => $producto->id,
            'titulo' => 'Stock bajo: '.$producto->nombre,
            'mensaje' => "El producto {$producto->nombre} tiene {$producto->stock_actual} unidades; el mínimo configurado es {$producto->stock_minimo}.",
            'tipo' => Notificacion::TIPO_STOCK_BAJO,
            'fecha_evento' => now(),
            'datos' => [
                'stock_actual' => $producto->stock_actual,
                'stock_minimo' => $producto->stock_minimo,
            ],
        ], $destinatarios);
    }

    private function estaBajoMinimo(Producto $producto): bool
    {
        return (float) $producto->stock_minimo > 0
            && (float) $producto->stock_actual <= (float) $producto->stock_minimo;
    }
}
