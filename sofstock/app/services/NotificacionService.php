<?php

namespace App\services;

use App\Models\Notificacion;
use App\Models\Usuario;
use App\Repositories\NotificacionRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NotificacionService
{
    public function __construct(
        private readonly NotificacionRepository $notificaciones
    ) {}

    public function enviarManual(Usuario $emisor, array $datos): Notificacion
    {
        $idsRoles = array_values(array_unique(array_map(
            'intval',
            $datos['roles'] ?? []
        )));

        $destinatarios = $this->notificaciones->usuariosActivosPorRoles($idsRoles)
            ->pluck('id')
            ->unique()
            ->values()
            ->all();

        if ($destinatarios === []) {
            throw ValidationException::withMessages([
                'destinatarios' => 'Selecciona al menos un rol que tenga usuarios activos.',
            ]);
        }

        return DB::transaction(function () use ($emisor, $datos, $destinatarios): Notificacion {
            return $this->notificaciones->crear([
                'usuario_emisor_id' => $emisor->getAuthIdentifier(),
                'titulo' => $datos['titulo'],
                'mensaje' => $datos['mensaje'],
                'tipo' => Notificacion::TIPO_MANUAL,
                'fecha_evento' => $datos['fecha_evento'] ?? null,
                'lugar' => $datos['lugar'] ?? null,
            ], $destinatarios);
        });
    }
}
