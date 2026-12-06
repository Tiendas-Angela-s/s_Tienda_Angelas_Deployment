<?php

namespace App\Policies;

use App\Models\Transferencia;
use App\Models\User;

class TransferenciaPolicy
{
    public function recibir(User $user, Transferencia $transferencia, int $puestoActivoId): bool
    {
        if ($user->esAdmin()) {
            return $transferencia->puesto_destino_id === $puestoActivoId;
        }
        return $transferencia->puesto_destino_id === $puestoActivoId
            && $transferencia->responsable_recepcion_id === $user->id;
    }

    public function resolverIncidencia(User $user): bool
    {
        return $user->esAdmin();
    }
}
