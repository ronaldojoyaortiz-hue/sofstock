<?php

namespace App\Services;

use App\Models\Notificacion;
use App\Models\LoteProducto;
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
            $cantidadComprada = (float) ($datos['cantidad_comprada'] ?? $datos['stock_actual'] ?? 0);
            $fechaCaducidad = $datos['fecha_caducidad'] ?? null;
            unset($datos['cantidad_comprada']);
            $datos['stock_actual'] = $cantidadComprada;

            $producto = $this->productoRepository->guardar($datos);
            if ($cantidadComprada > 0) {
                $this->crearLote($producto, $cantidadComprada, $fechaCaducidad, 'compra');
            }
            $this->actualizarFechaCaducidad($producto);
            $producto->refresh();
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
            $cantidadCompra = (float) ($datos['nueva_compra'] ?? 0);
            $fechaCaducidadCompra = $datos['fecha_caducidad_compra'] ?? null;
            $stockManual = array_key_exists('stock_actual', $datos)
                ? (float) $datos['stock_actual']
                : null;
            unset($datos['nueva_compra'], $datos['fecha_caducidad_compra']);
            $producto = $this->productoRepository->actualizar($id, $datos);

            if ($stockManual !== null) {
                $this->ajustarLotesAlStock($producto, $stockManual);
            }

            if ($cantidadCompra > 0) {
                $this->crearLote($producto, $cantidadCompra, $fechaCaducidadCompra, 'compra');
                $producto->increment('stock_actual', $cantidadCompra);
            }

            $this->actualizarFechaCaducidad($producto);
            $producto->refresh();

            if (! $estabaBajoMinimo) {
                $this->notificarStockBajo($producto);
            }

            return $producto;
        });
    }

    private function crearLote(Producto $producto, float $cantidad, ?string $fechaCaducidad, string $tipo): LoteProducto
    {
        return $producto->lotes()->create([
            'id_proveedor' => $producto->id_proveedor,
            'fecha_compra' => today()->toDateString(),
            'fecha_caducidad' => $fechaCaducidad,
            'cantidad_ingresada' => $cantidad,
            'cantidad_disponible' => $cantidad,
            'tipo' => $tipo,
        ]);
    }

    private function ajustarLotesAlStock(Producto $producto, float $stockDeseado): void
    {
        $lotes = $producto->lotes()
            ->where('cantidad_disponible', '>', 0)
            ->orderByRaw('fecha_caducidad IS NULL')
            ->orderBy('fecha_caducidad')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        $stockRegistrado = (float) $lotes->sum('cantidad_disponible');
        $diferencia = $stockDeseado - $stockRegistrado;

        if ($diferencia > 0) {
            $this->crearLote($producto, $diferencia, $producto->fecha_caducidad?->toDateString(), 'saldo_inicial');

            return;
        }

        $porDescontar = abs($diferencia);
        foreach ($lotes as $lote) {
            if ($porDescontar <= 0) {
                break;
            }

            $cantidad = min((float) $lote->cantidad_disponible, $porDescontar);
            $lote->decrement('cantidad_disponible', $cantidad);
            $porDescontar -= $cantidad;
        }
    }

    private function actualizarFechaCaducidad(Producto $producto): void
    {
        $fechaCaducidad = $producto->lotes()
            ->where('cantidad_disponible', '>', 0)
            ->whereNotNull('fecha_caducidad')
            ->min('fecha_caducidad');

        $producto->forceFill(['fecha_caducidad' => $fechaCaducidad])->save();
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
