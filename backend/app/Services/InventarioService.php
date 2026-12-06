<?php

namespace App\Services;

use App\Models\Existencia;
use App\Models\MovimientoInventario;
use App\Models\Puesto;
use App\Models\Transferencia;
use App\Models\TransferenciaDetalle;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventarioService
{
    public function __construct(
        private AlertasService $alertas,
        private SeguridadService $seguridad
    ) {}

    // CU-008 / FRQ-14: Ingreso de mercadería
    public function registrarIngreso(User $admin, int $puestoId, int $varianteId, int $cantidad, ?string $motivo = null): Existencia
    {
        if ($cantidad <= 0) {
            throw new RuntimeException('La cantidad de ingreso debe ser un entero positivo.', 422);
        }

        return DB::transaction(function () use ($admin, $puestoId, $varianteId, $cantidad, $motivo) {
            $existencia = Existencia::where('puesto_id', $puestoId)
                ->where('variante_id', $varianteId)
                ->lockForUpdate()
                ->first();

            if (!$existencia) {
                $existencia = Existencia::create([
                    'puesto_id' => $puestoId,
                    'variante_id' => $varianteId,
                    'saldo' => 0,
                    'reservado' => 0,
                    'primer_ingreso_en' => now(),
                ]);
            }

            $existencia->saldo += $cantidad;
            $existencia->primer_ingreso_en = $existencia->primer_ingreso_en ?? now();
            $existencia->save();

            MovimientoInventario::create([
                'variante_id' => $varianteId,
                'puesto_id' => $puestoId,
                'tipo' => 'ingreso',
                'cantidad' => $cantidad,
                'saldo_posterior' => $existencia->saldo,
                'origen_logico' => 'ingreso_manual',
                'motivo' => $motivo ?? 'Ingreso de mercadería',
                'responsable_id' => $admin->id,
                'registrado_en' => now(),
            ]);

            $this->seguridad->registrarAuditoria('inventario', 'ingreso_mercaderia', $admin->id, $puestoId, 'existencia', $existencia->id, ['cantidad' => $cantidad]);
            $this->alertas->evaluarDisponibilidad($existencia);

            return $existencia->fresh();
        });
    }

    // CU-010 / FRQ-15 / PA-10: Ajuste de stock motivado respetando reservas
    public function registrarAjuste(User $admin, int $puestoId, int $varianteId, int $nuevoSaldo, string $motivo): Existencia
    {
        if (trim($motivo) === '') {
            throw new RuntimeException('Debe indicar el motivo del ajuste de inventario.', 422);
        }

        return DB::transaction(function () use ($admin, $puestoId, $varianteId, $nuevoSaldo, $motivo) {
            $existencia = Existencia::where('puesto_id', $puestoId)
                ->where('variante_id', $varianteId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($nuevoSaldo < 0 || $nuevoSaldo < $existencia->reservado) {
                throw new RuntimeException(
                    "Ajuste rechazado: el saldo resultante ({$nuevoSaldo}) no puede ser negativo ni menor a las unidades reservadas ({$existencia->reservado}).",
                    422
                );
            }

            $diferencia = $nuevoSaldo - $existencia->saldo;
            $existencia->saldo = $nuevoSaldo;
            $existencia->save();

            MovimientoInventario::create([
                'variante_id' => $varianteId,
                'puesto_id' => $puestoId,
                'tipo' => 'ajuste',
                'cantidad' => $diferencia,
                'saldo_posterior' => $existencia->saldo,
                'origen_logico' => 'ajuste_manual',
                'motivo' => $motivo,
                'responsable_id' => $admin->id,
                'registrado_en' => now(),
            ]);

            $this->seguridad->registrarAuditoria('inventario', 'ajuste_stock', $admin->id, $puestoId, 'existencia', $existencia->id, [
                'diferencia' => $diferencia, 'motivo' => $motivo
            ]);
            $this->alertas->evaluarDisponibilidad($existencia);

            return $existencia->fresh();
        });
    }

    // CU-011 / FRQ-17, FRQ-18 / PC-04: Solicitar transferencia reservando stock en origen
    public function solicitarTransferencia(User $solicitante, int $origenId, int $destinoId, int $receptorId, array $items): Transferencia
    {
        if ($origenId === $destinoId) {
            throw new RuntimeException('El puesto de origen y destino deben ser distintos.', 422);
        }
        if (Puesto::whereIn('id', [$origenId, $destinoId])->where('activo', true)->count() !== 2) {
            throw new RuntimeException('Ambos puestos deben estar activos para realizar la transferencia.', 422);
        }

        return DB::transaction(function () use ($solicitante, $origenId, $destinoId, $receptorId, $items) {
            $transferencia = Transferencia::create([
                'codigo' => 'TR-' . str_pad((string) (Transferencia::count() + 1), 5, '0', STR_PAD_LEFT),
                'puesto_origen_id' => $origenId,
                'puesto_destino_id' => $destinoId,
                'responsable_origen_id' => $solicitante->id,
                'responsable_recepcion_id' => $receptorId,
                'estado' => 'pendiente',
            ]);

            foreach ($items as $item) {
                $existencia = Existencia::where('puesto_id', $origenId)
                    ->where('variante_id', $item['variante_id'])
                    ->lockForUpdate()
                    ->first();

                $disponible = $existencia ? ($existencia->saldo - $existencia->reservado) : 0;
                if (!$existencia || $disponible < $item['cantidad']) {
                    throw new RuntimeException("Stock disponible insuficiente en origen para variante {$item['variante_id']} (Disponible: {$disponible}).", 409);
                }

                $existencia->reservado += $item['cantidad'];
                $existencia->save();

                TransferenciaDetalle::create([
                    'transferencia_id' => $transferencia->id,
                    'variante_id' => $item['variante_id'],
                    'cantidad_solicitada' => $item['cantidad'],
                ]);

                $this->alertas->evaluarDisponibilidad($existencia);
            }

            $this->seguridad->registrarAuditoria('transferencia', 'solicitar_transferencia', $solicitante->id, $origenId, 'transferencia', $transferencia->id);
            return $transferencia->load('detalles.variante');
        });
    }

    // CU-011 / FRQ-19 / PC-04, PC-05: Confirmar recepción (idempotente; discrepancia -> en_revision)
    public function confirmarRecepcion(User $receptor, Transferencia $transferencia, int $puestoActivoId, array $conteos, ?string $motivoDiferencia = null): Transferencia
    {
        return DB::transaction(function () use ($receptor, $transferencia, $puestoActivoId, $conteos, $motivoDiferencia) {
            $tr = Transferencia::where('id', $transferencia->id)->lockForUpdate()->with('detalles')->firstOrFail();

            // Idempotencia: reintento sobre transferencia ya completada devuelve el resultado previo sin mover saldos otra vez
            if ($tr->estado === 'completada') {
                return $tr;
            }
            if ($tr->estado !== 'pendiente') {
                throw new RuntimeException("La transferencia está en estado '{$tr->estado}' y requiere atención administrativa.", 409);
            }
            if ($tr->puesto_destino_id !== $puestoActivoId) {
                throw new RuntimeException('La recepción solo puede confirmarse desde el puesto de destino.', 403);
            }
            if (!$receptor->esAdmin() && $tr->responsable_recepcion_id !== $receptor->id) {
                throw new RuntimeException('Solo el responsable asignado de recepción puede confirmar esta transferencia.', 403);
            }

            $hayDiscrepancia = false;
            foreach ($tr->detalles as $det) {
                $recibido = (int) ($conteos[$det->variante_id] ?? 0);
                $det->cantidad_recibida = $recibido;
                $det->save();
                if ($recibido !== $det->cantidad_solicitada) {
                    $hayDiscrepancia = true;
                }
            }

            if ($hayDiscrepancia) {
                // PC-05: Discrepancia pasa a revisión manteniendo la reserva en origen y sin alterar destino
                $tr->update([
                    'estado' => 'en_revision',
                    'motivo_incidencia' => $motivoDiferencia ?? 'Diferencia entre cantidad enviada y recibida.',
                ]);
                $this->seguridad->registrarAuditoria('transferencia', 'discrepancia_transferencia', $receptor->id, $puestoActivoId, 'transferencia', $tr->id, [
                    'motivo' => $tr->motivo_incidencia,
                ]);
                return $tr->fresh('detalles');
            }

            // Coincidencia exacta: mover existencias una sola vez
            foreach ($tr->detalles as $det) {
                $origen = Existencia::where('puesto_id', $tr->puesto_origen_id)
                    ->where('variante_id', $det->variante_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $origen->saldo -= $det->cantidad_solicitada;
                $origen->reservado -= $det->cantidad_solicitada;
                $origen->save();

                $destino = Existencia::where('puesto_id', $tr->puesto_destino_id)
                    ->where('variante_id', $det->variante_id)
                    ->lockForUpdate()
                    ->first();
                if (!$destino) {
                    $destino = Existencia::create([
                        'puesto_id' => $tr->puesto_destino_id,
                        'variante_id' => $det->variante_id,
                        'saldo' => 0,
                        'reservado' => 0,
                        'primer_ingreso_en' => now(),
                    ]);
                }
                $destino->saldo += $det->cantidad_solicitada;
                $destino->save();

                MovimientoInventario::create([
                    'variante_id' => $det->variante_id,
                    'puesto_id' => $tr->puesto_origen_id,
                    'tipo' => 'transferencia_salida',
                    'cantidad' => -$det->cantidad_solicitada,
                    'saldo_posterior' => $origen->saldo,
                    'origen_logico' => 'transferencia',
                    'referencia_id' => $tr->id,
                    'responsable_id' => $receptor->id,
                    'registrado_en' => now(),
                ]);
                MovimientoInventario::create([
                    'variante_id' => $det->variante_id,
                    'puesto_id' => $tr->puesto_destino_id,
                    'tipo' => 'transferencia_entrada',
                    'cantidad' => $det->cantidad_solicitada,
                    'saldo_posterior' => $destino->saldo,
                    'origen_logico' => 'transferencia',
                    'referencia_id' => $tr->id,
                    'responsable_id' => $receptor->id,
                    'registrado_en' => now(),
                ]);

                $this->alertas->evaluarDisponibilidad($origen);
                $this->alertas->evaluarDisponibilidad($destino);
            }

            $tr->update(['estado' => 'completada', 'confirmada_en' => now()]);
            $this->seguridad->registrarAuditoria('transferencia', 'confirmar_transferencia', $receptor->id, $puestoActivoId, 'transferencia', $tr->id);
            return $tr->fresh('detalles');
        });
    }

    // CU-011 A2/A3: Resolución administrativa o cancelación con liberación de reserva
    public function resolverIncidencia(User $admin, Transferencia $transferencia, string $accion, string $motivo): Transferencia
    {
        return DB::transaction(function () use ($admin, $transferencia, $accion, $motivo) {
            $tr = Transferencia::where('id', $transferencia->id)->lockForUpdate()->with('detalles')->firstOrFail();
            if (!in_array($tr->estado, ['pendiente', 'en_revision'], true)) {
                throw new RuntimeException('La transferencia ya fue finalizada.', 409);
            }

            if ($accion === 'cancelar') {
                foreach ($tr->detalles as $det) {
                    $origen = Existencia::where('puesto_id', $tr->puesto_origen_id)
                        ->where('variante_id', $det->variante_id)
                        ->lockForUpdate()
                        ->firstOrFail();
                    $origen->reservado = max(0, $origen->reservado - $det->cantidad_solicitada);
                    $origen->save();
                    $this->alertas->evaluarDisponibilidad($origen);
                }
                $tr->update(['estado' => 'cancelada', 'motivo_incidencia' => $motivo, 'resuelto_por' => $admin->id]);
            } else {
                // Confirmar con cantidades verificadas
                $conteos = [];
                foreach ($tr->detalles as $det) {
                    $conteos[$det->variante_id] = $det->cantidad_solicitada;
                }
                $tr->update(['estado' => 'pendiente', 'motivo_incidencia' => $motivo, 'resuelto_por' => $admin->id]);
                return $this->confirmarRecepcion($admin, $tr, $tr->puesto_destino_id, $conteos);
            }

            $this->seguridad->registrarAuditoria('transferencia', 'resolver_incidencia', $admin->id, $tr->puesto_origen_id, 'transferencia', $tr->id, [
                'accion' => $accion, 'motivo' => $motivo
            ]);
            return $tr->fresh('detalles');
        });
    }
}
