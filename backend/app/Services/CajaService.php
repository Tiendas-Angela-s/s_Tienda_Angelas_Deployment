<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\MetodoPago;
use App\Models\MovimientoCaja;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CajaService
{
    public function __construct(private SeguridadService $seguridad) {}

    // CU-023 / FRQ-42 / PA-23: Solo una caja abierta por puesto
    public function abrirCaja(User $user, int $puestoId, float $efectivoInicial): Caja
    {
        return DB::transaction(function () use ($user, $puestoId, $efectivoInicial) {
            $abierta = Caja::where('puesto_id', $puestoId)->where('estado', 'abierta')->lockForUpdate()->exists();
            if ($abierta) {
                throw new RuntimeException('Ya existe una caja abierta en este puesto.', 409);
            }

            $caja = Caja::create([
                'puesto_id' => $puestoId,
                'usuario_apertura_id' => $user->id,
                'estado' => 'abierta',
                'efectivo_inicial' => round($efectivoInicial, 2),
                'abierta_en' => now(),
            ]);

            $this->seguridad->registrarAuditoria('caja', 'abrir_caja', $user->id, $puestoId, 'caja', $caja->id, [
                'efectivo_inicial' => $efectivoInicial
            ]);
            return $caja;
        });
    }

    // CU-024 / FRQ-43, FRQ-44 / PA-24
    public function registrarMovimiento(User $user, int $puestoId, array $data): MovimientoCaja
    {
        if ($data['tipo'] === 'gasto_negocio' && !$user->esAdmin()) {
            throw new RuntimeException('Solo la administradora puede registrar gastos del negocio (FRQ-44).', 403);
        }

        return DB::transaction(function () use ($user, $puestoId, $data) {
            $caja = Caja::where('puesto_id', $puestoId)->where('estado', 'abierta')->lockForUpdate()->first();
            if (!$caja) {
                throw new RuntimeException('No existe una caja abierta en el puesto activo.', 409);
            }

            $mov = MovimientoCaja::create([
                'caja_id' => $caja->id,
                'puesto_id' => $puestoId,
                'metodo_pago_id' => $data['metodo_pago_id'],
                'tipo' => $data['tipo'],
                'clasificacion' => $data['clasificacion'] ?? null,
                'concepto' => $data['concepto'],
                'importe' => round((float) $data['importe'], 2),
                'usuario_id' => $user->id,
                'registrado_en' => now(),
            ]);

            $this->seguridad->registrarAuditoria('caja', 'movimiento_caja', $user->id, $puestoId, 'movimiento_caja', $mov->id, [
                'tipo' => $mov->tipo, 'importe' => $mov->importe
            ]);
            return $mov;
        });
    }

    // CU-023 / FRQ-45, FRQ-46 / PC-06: Arqueo de efectivo + medios digitales por separado
    public function cerrarCaja(User $user, int $puestoId, float $efectivoContado, ?string $observacion = null): Caja
    {
        return DB::transaction(function () use ($user, $puestoId, $efectivoContado, $observacion) {
            $caja = Caja::where('puesto_id', $puestoId)->where('estado', 'abierta')->lockForUpdate()->first();
            if (!$caja) {
                throw new RuntimeException('No existe una caja abierta para cerrar en este puesto.', 409);
            }

            $metodosEfectivoIds = MetodoPago::where('es_efectivo', true)->pluck('id')->all();

            $ventasPorMedio = Venta::where('caja_id', $caja->id)
                ->selectRaw('metodo_pago_id, metodo_pago_nombre, SUM(total) as total')
                ->groupBy('metodo_pago_id', 'metodo_pago_nombre')
                ->get();

            $ventasEfectivo = (float) $ventasPorMedio->whereIn('metodo_pago_id', $metodosEfectivoIds)->sum('total');

            $ingresosManualesEfectivo = (float) MovimientoCaja::where('caja_id', $caja->id)
                ->where('tipo', 'ingreso_manual')
                ->whereIn('metodo_pago_id', $metodosEfectivoIds)
                ->sum('importe');

            $egresosYGastosEfectivo = (float) MovimientoCaja::where('caja_id', $caja->id)
                ->whereIn('tipo', ['egreso_manual', 'gasto_negocio'])
                ->whereIn('metodo_pago_id', $metodosEfectivoIds)
                ->sum('importe');

            $efectivoEsperado = round((float) $caja->efectivo_inicial + $ventasEfectivo + $ingresosManualesEfectivo - $egresosYGastosEfectivo, 2);
            $diferencia = round($efectivoContado - $efectivoEsperado, 2);

            if ($diferencia != 0.0 && empty(trim((string) $observacion))) {
                throw new RuntimeException('Existe diferencia en el arqueo de efectivo; debe ingresar una observación.', 422);
            }

            $resumenMedios = $ventasPorMedio->mapWithKeys(fn ($v) => [$v->metodo_pago_nombre => round((float) $v->total, 2)])->all();

            $caja->update([
                'usuario_cierre_id' => $user->id,
                'estado' => 'cerrada',
                'efectivo_esperado' => $efectivoEsperado,
                'efectivo_contado' => round($efectivoContado, 2),
                'diferencia' => $diferencia,
                'observacion_cierre' => $observacion,
                'resumen_medios_pago' => $resumenMedios,
                'cerrada_en' => now(),
            ]);

            $this->seguridad->registrarAuditoria('caja', 'cerrar_caja', $user->id, $puestoId, 'caja', $caja->id, [
                'esperado' => $efectivoEsperado, 'contado' => $efectivoContado, 'diferencia' => $diferencia
            ]);

            return $caja->fresh();
        });
    }
}
