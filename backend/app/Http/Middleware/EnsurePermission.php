<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permiso)
    {
        $user = $request->user();
        if (!$user || !$user->activo || !$user->tienePermiso($permiso)) {
            return response()->json([
                'message' => 'No cuenta con permisos autorizados para ejecutar esta operación.',
                'code' => 'ACCESO_DENEGADO',
            ], 403);
        }

        return $next($request);
    }
}
