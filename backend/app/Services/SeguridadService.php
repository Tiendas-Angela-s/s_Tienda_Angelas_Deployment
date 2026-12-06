<?php

namespace App\Services;

use App\Models\AuditoriaEvento;
use App\Models\Caja;
use App\Models\IntentoFallido;
use App\Models\Puesto;
use App\Models\SesionOperativa;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class SeguridadService
{
    public function registrarAuditoria(
        string $tipo,
        string $operacion,
        ?int $usuarioId,
        ?int $puestoId = null,
        ?string $refTipo = null,
        ?int $refId = null,
        array $detalle = []
    ): AuditoriaEvento {
        // NFRQ-06 / CU-035: Si falla esta escritura dentro de una transacción crítica, se revierte toda la operación
        return AuditoriaEvento::create([
            'tipo' => $tipo,
            'operacion' => $operacion,
            'usuario_id' => $usuarioId,
            'puesto_id' => $puestoId,
            'referencia_tipo' => $refTipo,
            'referencia_id' => $refId,
            'detalle' => $detalle,
            'ocurrido_en' => now(),
        ]);
    }

    // CU-032 / CU-036 / FRQ-58 / FRQ-66
    public function autenticar(string $email, string $password, string $ip): array
    {
        $maxIntentos = (int) env('AUTH_MAX_INTENTOS_FALLIDOS', 5);
        $minutosBloqueo = (int) env('AUTH_BLOQUEO_MINUTOS', 15);
        $user = User::where('email', $email)->with(['role.permisos', 'puestosAutorizados'])->first();

        if ($user && $user->bloqueado_hasta && $user->bloqueado_hasta->isFuture()) {
            $this->registrarIntentoFallido($email, $ip, 'cuenta_bloqueada');
            throw new RuntimeException('Acceso denegado temporalmente. Intente nuevamente más tarde.', 423);
        }

        if (!$user || !$user->activo || !Hash::check($password, $user->password)) {
            $this->registrarIntentoFallido($email, $ip, $user && !$user->activo ? 'cuenta_inactiva' : 'credenciales_invalidas');

            $recientes = IntentoFallido::where('identificador', $email)
                ->where('registrado_en', '>=', now()->subMinutes($minutosBloqueo))
                ->count();

            if ($user && $recientes >= $maxIntentos) {
                $user->update(['bloqueado_hasta' => now()->addMinutes($minutosBloqueo)]);
            }

            // NFRQ-03: Mensaje genérico que protege el estado de la cuenta
            throw new RuntimeException('Credenciales inválidas o acceso no habilitado.', 401);
        }

        $token = $user->createToken('angelas-spa')->plainTextToken;
        $this->registrarAuditoria('seguridad', 'autenticacion_exitosa', $user->id, null, 'user', $user->id);

        return [
            'token' => $token,
            'user' => $user,
            'puestos_autorizados' => $user->puestosAutorizados()->where('activo', true)->get(),
        ];
    }

    private function registrarIntentoFallido(string $identificador, string $ip, string $motivo): void
    {
        // FRQ-66: Nunca se almacena contraseña
        IntentoFallido::create([
            'identificador' => $identificador,
            'ip_origen' => $ip,
            'motivo' => $motivo,
            'registrado_en' => now(),
        ]);
    }

    // CU-033 / CU-034 / FRQ-59 / FRQ-61 / FRQ-62
    public function iniciarOCambiarPuesto(User $user, int $puestoDestinoId, bool $esCambio = false): array
    {
        $puesto = Puesto::where('id', $puestoDestinoId)->where('activo', true)->first();
        if (!$puesto || !$user->puestosAutorizados()->where('puestos.id', $puestoDestinoId)->exists()) {
            throw new RuntimeException('El puesto seleccionado no está activo o no está autorizado para su cuenta.', 403);
        }

        return DB::transaction(function () use ($user, $puesto, $esCambio) {
            $sesionActiva = SesionOperativa::where('user_id', $user->id)
                ->where('estado', 'activa')
                ->lockForUpdate()
                ->first();

            $avisoCajaAnterior = null;

            if ($sesionActiva) {
                if (!$esCambio) {
                    // PC-07 / FRQ-62: Impedir sesiones operativas simultáneas por cuenta
                    throw new RuntimeException(
                        'Ya existe una sesión operativa vigente para esta cuenta. Cierre o cambie su sesión de forma controlada.',
                        409
                    );
                }

                $cajaAbierta = Caja::where('puesto_id', $sesionActiva->puesto_id)->where('estado', 'abierta')->exists();
                if ($cajaAbierta) {
                    $avisoCajaAnterior = 'La caja del puesto anterior permanece abierta y asociada a dicho puesto.';
                }

                $sesionActiva->update([
                    'estado' => 'cerrada',
                    'finalizada_en' => now(),
                ]);
            }

            $nueva = SesionOperativa::create([
                'user_id' => $user->id,
                'puesto_id' => $puesto->id,
                'token_hash' => hash('sha256', Str::uuid()->toString()),
                'estado' => 'activa',
                'iniciada_en' => now(),
            ]);

            $this->registrarAuditoria(
                'seguridad',
                $esCambio ? 'cambio_puesto' : 'inicio_sesion_puesto',
                $user->id,
                $puesto->id,
                'sesion_operativa',
                $nueva->id
            );

            return ['sesion' => $nueva->load('puesto'), 'aviso' => $avisoCajaAnterior];
        });
    }

    // CU-030 A3 / FRQ-55: Desactivar usuario y revocar sesión sin perder historial
    public function desactivarUsuario(User $admin, User $objetivo): User
    {
        return DB::transaction(function () use ($admin, $objetivo) {
            $objetivo->update(['activo' => false]);
            SesionOperativa::where('user_id', $objetivo->id)
                ->where('estado', 'activa')
                ->update(['estado' => 'revocada', 'finalizada_en' => now()]);
            $objetivo->tokens()->delete();

            $this->registrarAuditoria('seguridad', 'desactivar_usuario', $admin->id, null, 'user', $objetivo->id);
            return $objetivo->fresh();
        });
    }
}
