<?php

namespace App\Policies;

use App\Models\User;

class ReportePolicy
{
    public function verCostosYMargenes(User $user): bool
    {
        return $user->esAdmin();
    }

    public function verDesempeno(User $user): bool
    {
        return $user->esAdmin(); // PA-43: Rechazar acceso de vendedora
    }

    public function exportar(User $user): bool
    {
        return $user->esAdmin(); // Sección 4.4
    }
}
