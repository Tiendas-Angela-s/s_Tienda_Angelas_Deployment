<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venta;

class VentaPolicy
{
    // CU-021 / PA-21: Administradora ve todas; Vendedora solo sus propias ventas
    public function view(User $user, Venta $venta): bool
    {
        return $user->esAdmin() || $venta->usuario_id === $user->id;
    }

    // CU-022 / FRQ-35: Corrección reservada a Administradora
    public function corregir(User $user, Venta $venta): bool
    {
        return $user->esAdmin() && $user->tienePermiso('ventas.corregir');
    }
}
