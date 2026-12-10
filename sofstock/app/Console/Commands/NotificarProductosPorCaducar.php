<?php

namespace App\Console\Commands;

use App\Models\LoteProducto;
use App\Models\Notificacion;
use App\Models\Usuario;
use App\Repositories\NotificacionRepository;
use Illuminate\Console\Command;

class NotificarProductosPorCaducar extends Command
{
    protected $signature = 'alertas:caducidad';

    protected $description = 'Notifica a los roles autorizados sobre lotes próximos a vencer';

    public function handle(NotificacionRepository $notificaciones): int
    {
        $destinatarios = Usuario::query()
            ->where('activo', true)
            ->get(['id'])
            ->filter(fn (Usuario $usuario): bool => $usuario->can('acceder alertas_caducidad')
                && $usuario->can('ver alertas_caducidad')
                && $usuario->can('acceder notificaciones')
                && $usuario->can('ver notificaciones'))
            ->modelKeys();

        if ($destinatarios === []) {
            $this->info('No hay usuarios activos con permisos para recibir alertas de caducidad.');

            return self::SUCCESS;
        }

        $hoy = today();
        $limite = $hoy->copy()->addDays(30);
        $enviadas = 0;

        LoteProducto::query()
            ->with(['producto.categoria', 'proveedor'])
            ->withSum('mermas as cantidad_danada', 'cantidad')
            ->whereNotNull('fecha_caducidad')
            ->whereDate('fecha_caducidad', '>=', $hoy)
            ->whereDate('fecha_caducidad', '<=', $limite)
            ->where('cantidad_disponible', '>', 0)
            ->orderBy('fecha_caducidad')
            ->get()
            ->each(function (LoteProducto $lote) use ($destinatarios, $notificaciones, &$enviadas): void {
                $producto = $lote->producto;
                if (! $producto) {
                    return;
                }

                $fechaCaducidad = $lote->fecha_caducidad->toDateString();

                $notificacionExistente = Notificacion::query()
                    ->where('id_producto', $producto->getKey())
                    ->where('tipo', Notificacion::TIPO_CADUCIDAD)
                    ->where('datos->lote_id', $lote->getKey())
                    ->where('datos->fecha_caducidad', $fechaCaducidad)
                    ->first();

                if ($notificacionExistente) {
                    $destinatariosAgregados = $notificacionExistente
                        ->usuariosDestinatarios()
                        ->syncWithoutDetaching($destinatarios)['attached'];
                    if ($destinatariosAgregados !== []) {
                        $enviadas++;
                    }

                    return;
                }

                $notificaciones->crear([
                    'id_producto' => $producto->getKey(),
                    'titulo' => 'Lote próximo a vencer: '.$producto->nombre,
                    'mensaje' => "El lote del producto {$producto->nombre} vence el {$lote->fecha_caducidad->format('d/m/Y')}. Quedan {$lote->cantidad_disponible} {$producto->unidad_base}.",
                    'tipo' => Notificacion::TIPO_CADUCIDAD,
                    'fecha_evento' => $lote->fecha_caducidad->startOfDay(),
                    'datos' => [
                        'lote_id' => $lote->getKey(),
                        'fecha_caducidad' => $fechaCaducidad,
                        'categoria' => $producto->categoria?->nombre,
                        'proveedor' => $lote->proveedor?->razon_social,
                        'cantidad' => $lote->cantidad_disponible,
                        'cantidad_comprada' => $lote->cantidad_ingresada,
                        'cantidad_danada' => $lote->cantidad_danada ?? 0,
                        'unidad' => $producto->unidad_base,
                    ],
                ], $destinatarios);

                $enviadas++;
            });

        $this->info("Se enviaron {$enviadas} alertas de caducidad.");

        return self::SUCCESS;
    }
}
