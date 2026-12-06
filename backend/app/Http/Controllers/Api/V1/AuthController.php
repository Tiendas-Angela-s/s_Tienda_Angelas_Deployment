<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Caja;
use App\Models\SesionOperativa;
use App\Services\SeguridadService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private SeguridadService $seguridad) {}

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $result = $this->seguridad->autenticar($data['email'], $data['password'], (string) $request->ip());
        return response()->json($result);
    }

    // POST /api/v1/sesion/puesto (Sección 8.3)
    public function seleccionarOCambiarPuesto(Request $request)
    {
        $data = $request->validate([
            'puesto_id' => 'required|integer|exists:puestos,id',
            'es_cambio' => 'sometimes|boolean',
        ]);
        $res = $this->seguridad->iniciarOCambiarPuesto(
            $request->user(),
            (int) $data['puesto_id'],
            (bool) ($data['es_cambio'] ?? false)
        );
        return response()->json($res);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        SesionOperativa::where('user_id', $user->id)->where('estado', 'activa')->update([
            'estado' => 'cerrada', 'finalizada_en' => now()
        ]);
        $user->currentAccessToken()?->delete();
        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    public function me(Request $request)
    {
        $user = $request->user()->load(['role.permisos', 'puestosAutorizados']);
        $sesion = SesionOperativa::where('user_id', $user->id)->where('estado', 'activa')->with('puesto')->first();
        $caja = $sesion ? Caja::where('puesto_id', $sesion->puesto_id)->where('estado', 'abierta')->first() : null;
        return response()->json(['user' => $user, 'sesion_operativa' => $sesion, 'caja_abierta' => $caja]);
    }
}
