<?php

namespace App\Http\Middleware;

use App\Models\SesionOperativa;
use Closure;
use Illuminate\Http\Request;

class EnsureActiveOperationalSession
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $sesion = SesionOperativa::where('user_id', $user->id)
            ->where('estado', 'activa')
            ->with('puesto')
            ->first();

        if (!$sesion || !$sesion->puesto?->activo) {
            return response()->json([
                'message' => 'Debe iniciar una sesión operativa en un puesto activo para continuar.',
                'code' => 'SESION_OPERATIVA_REQUERIDA',
                'action_hint' => 'Seleccione un puesto autorizado en la pantalla de acceso.'
            ], 409);
        }

        $request->attributes->set('sesion_operativa', $sesion);
        return $next($request);
    }
}
