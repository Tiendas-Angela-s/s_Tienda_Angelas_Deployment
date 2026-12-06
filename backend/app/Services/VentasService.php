<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Existencia;
use App\Models\MetodoPago;
use App\Models\MovimientoInventario;
use App\Models\NotaVenta;
use App\Models\NotaVentaVersion;
use App\Models\OperacionInusual;
use App\Models\Promocion;
use App\Models\SesionOperativa;
use App\Models\User;
use App\Models\Variante;
use App\Models\Venta;
use App\Models\VentaCorreccion;
use App\Models\VentaDetalle;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class VentasService
{
    public function __construct(
        private AlertasService $alertas,
        private SeguridadService $seguridad
    ) {}

    // CU-019: Distribución determinista de descuento con redondeo a 2 decimales
    public function distribuirDescuento(array $lineas, string $tipoBeneficio, float $valorBeneficio, ?Promocion $promocion = null): array
    {
        $subtotalBruto = round(array_sum(array_map(fn ($l) => $l['cantidad'] * $l['precio_unitario'], $lineas)), 2);
        $descuentoObjetivo = 0.0;

        if ($tipoBeneficio === 'porcentaje') {
            if ($valorBeneficio < 0 || $valorBeneficio > 100) {
                throw new RuntimeException('El descuento porcentual debe estar entre 0% y 100%.', 422);
            }
            $descuentoObjetivo = round($subtotalBruto * ($valorBeneficio / 100), 2);
        } elseif ($tipoBeneficio === 'monto_fijo') {
            if ($valorBeneficio < 0 || $valorBeneficio > $subtotalBruto) {
                throw new RuntimeException('El descuento fijo no puede exceder el subtotal elegible.', 422);
            }
            $descuentoObjetivo = round($valorBeneficio, 2);
        } elseif ($tipoBeneficio === 'promocion' && $promocion) {
            $hoy = now()->toDateString();
            if (!$promocion->activa || $hoy < $promocion->fecha_inicio->toDateString() || $hoy > $promocion->fecha_fin->toDateString()) {
                throw new RuntimeException('La promoción seleccionada no está vigente.', 422);
            }
            $descuentoObjetivo = $promocion->tipo === 'porcentaje'
                ? round($subtotalBruto * ((float) $promocion->valor / 100), 2)
                : min($subtotalBruto, round((float) $promocion->valor, 2));
        }

        $acumulado = 0.0;
        $resultado = [];
        $count = count($lineas);

        foreach ($lineas as $idx => $l) {
            $brutoLinea = round($l['cantidad'] * $l['precio_unitario'], 2);
            if ($subtotalBruto <= 0 || $descuentoObjetivo <= 0) {
                $descLinea = 0.0;
            } elseif ($idx === $count - 1) {
                // Residuo determinista en la última línea elegible
                $descLinea = round($descuentoObjetivo - $acumulado, 2);
            } else {
                $descLinea = round($descuentoObjetivo * ($brutoLinea / $subtotalBruto), 2);
                $acumulado = round($acumulado + $descLinea, 2);
            }
            $resultado[] = array_merge($l, [
                'descuento_linea' => $descLinea,
                'subtotal_neto' => round($brutoLinea - $descLinea, 2),
            ]);
        }

        return [
            'subtotal' => $subtotalBruto,
            'descuento_total' => $descuentoObjetivo,
            'total' => round($subtotalBruto - $descuentoObjetivo, 2),
            'lineas' => $resultado,
        ];
    }

    // CU-017, CU-012, CU-018, CU-019, CU-020, CU-025, CU-026 (PC-01, PC-02)
    public function confirmarVenta(User $user, SesionOperativa $sesion, array $data): Venta
    {
        // PC-02: Idempotencia por clave_operacion
        $existente = Venta::where('clave_operacion', $data['clave_operacion'])->with(['detalles', 'nota'])->first();
        if ($existente) {
            return $existente;
        }

        return DB::transaction(function () use ($user, $sesion, $data) {
            $puestoId = $sesion->puesto_id;
            $caja = Caja::where('puesto_id', $puestoId)->where('estado', 'abierta')->lockForUpdate()->first();
            if (!$caja) {
                throw new RuntimeException('No puede confirmar ventas con la caja cerrada en el puesto activo.', 409);
            }

            $metodo = MetodoPago::where('id', $data['metodo_pago_id'])->where('activo', true)->first();
            if (!$metodo) {
                throw new RuntimeException('El método de pago seleccionado no está activo.', 422);
            }

            // Cliente opcional (FRQ-51 / Sección 11.3)
            $clienteId = null;
            if (!empty($data['cliente'])) {
                if (!empty($data['cliente']['id'])) {
                    $clienteId = $data['cliente']['id'];
                } else {
                    $cliente = Cliente::create([
                        'nombre' => $data['cliente']['nombre'],
                        'contacto' => $data['cliente']['contacto'] ?? null,
                        'finalidad' => $data['cliente']['finalidad'] ?? 'Registro operativo de venta',
                    ]);
                    $clienteId = $cliente->id;
                }
            }

            $promocion = !empty($data['promocion_id']) ? Promocion::find($data['promocion_id']) : null;
            $calculo = $this->distribuirDescuento(
                $data['items'],
                $data['tipo_beneficio'] ?? 'ninguno',
                (float) ($data['valor_beneficio'] ?? 0),
                $promocion
            );

            $tienePrecioInusual = false;
            $venta = Venta::create([
                'clave_operacion' => $data['clave_operacion'],
                'puesto_id' => $puestoId,
                'sesion_operativa_id' => $sesion->id,
                'caja_id' => $caja->id,
                'usuario_id' => $user->id,
                'metodo_pago_id' => $metodo->id,
                'metodo_pago_nombre' => $metodo->nombre,
                'cliente_id' => $clienteId,
                'promocion_id' => $promocion?->id,
                'tipo_beneficio' => $data['tipo_beneficio'] ?? 'ninguno',
                'valor_beneficio' => (float) ($data['valor_beneficio'] ?? 0),
                'subtotal' => $calculo['subtotal'],
                'descuento_total' => $calculo['descuento_total'],
                'total' => $calculo['total'],
                'tiene_precio_inusual' => false,
                'confirmada_en' => now(),
            ]);

            foreach ($calculo['lineas'] as $linea) {
                $variante = Variante::with('producto')->findOrFail($linea['variante_id']);
                $existencia = Existencia::where('puesto_id', $puestoId)
                    ->where('variante_id', $variante->id)
                    ->lockForUpdate()
                    ->first();

                $disponible = $existencia ? ($existencia->saldo - $existencia->reservado) : 0;
                if (!$existencia || $disponible < $linea['cantidad']) {
                    throw new RuntimeException("Stock insuficiente para {$variante->sku} en este puesto (Disponible: {$disponible}).", 409);
                }

                $prod = $variante->producto;
                $fueraRango = ($prod->precio_minimo !== null && $linea['precio_unitario'] < (float) $prod->precio_minimo)
                    || ($prod->precio_maximo !== null && $linea['precio_unitario'] > (float) $prod->precio_maximo);

                if ($fueraRango) {
                    $tienePrecioInusual = true;
                }

                // FRQ-13: Copiar costo unitario vigente al detalle histórico
                $costoHistorico = $variante->costoVigente()?->costo_unitario;

                VentaDetalle::create([
                    'venta_id' => $venta->id,
                    'variante_id' => $variante->id,
                    'cantidad' => $linea['cantidad'],
                    'precio_sugerido' => $prod->precio_sugerido,
                    'precio_unitario' => $linea['precio_unitario'],
                    'descuento_linea' => $linea['descuento_linea'],
                    'subtotal_neto' => $linea['subtotal_neto'],
                    'costo_unitario_historico' => $costoHistorico,
                    'precio_fuera_rango' => $fueraRango,
                ]);

                // CU-012 / FRQ-32: Egreso de inventario en la misma transacción
                $existencia->saldo -= $linea['cantidad'];
                $existencia->ultima_venta_en = now();
                $existencia->save();

                MovimientoInventario::create([
                    'variante_id' => $variante->id,
                    'puesto_id' => $puestoId,
                    'tipo' => 'egreso_venta',
                    'cantidad' => -$linea['cantidad'],
                    'saldo_posterior' => $existencia->saldo,
                    'origen_logico' => 'venta',
                    'referencia_id' => $venta->id,
                    'responsable_id' => $user->id,
                    'registrado_en' => now(),
                ]);

                $this->alertas->evaluarDisponibilidad($existencia);
            }

            if ($tienePrecioInusual) {
                $venta->update(['tiene_precio_inusual' => true]);
                OperacionInusual::create([
                    'venta_id' => $venta->id,
                    'puesto_id' => $puestoId,
                    'responsable_id' => $user->id,
                    'importe' => $venta->total,
                    'motivo' => $data['motivo_precio_inusual'] ?? 'Precio manual confirmado fuera del rango configurado.',
                    'registrada_en' => now(),
                ]);
            }

            // CU-025 / FRQ-49: Nota de venta con correlativo único
            $correlativo = 'NV-' . str_pad((string) (NotaVenta::count() + 1), 6, '0', STR_PAD_LEFT);
            $snapshot = $this->armarSnapshotNota($venta->fresh(['detalles.variante.producto', 'puesto', 'usuario', 'cliente']), $correlativo, 1);
            $nota = NotaVenta::create([
                'venta_id' => $venta->id,
                'correlativo' => $correlativo,
                'version_actual' => 1,
                'contenido_snapshot' => $snapshot,
            ]);
            NotaVentaVersion::create([
                'nota_venta_id' => $nota->id,
                'version' => 1,
                'contenido_snapshot' => $snapshot,
                'generada_en' => now(),
            ]);

            $this->seguridad->registrarAuditoria('venta', 'confirmar_venta', $user->id, $puestoId, 'venta', $venta->id, [
                'correlativo' => $correlativo, 'total' => $venta->total
            ]);

            return $venta->fresh(['detalles.variante.producto', 'nota', 'puesto', 'usuario', 'cliente']);
        });
    }

    // CU-022 / FRQ-35..37 / PC-03: Corregir venta dentro del plazo T y con caja original abierta
    public function corregirVenta(User $admin, Venta $venta, array $data): Venta
    {
        $plazoMin = (int) env('VENTA_CORRECCION_PLAZO_MINUTOS', 60);

        return DB::transaction(function () use ($admin, $venta, $data, $plazoMin) {
            $v = Venta::where('id', $venta->id)->lockForUpdate()->with(['detalles', 'caja', 'nota'])->firstOrFail();

            if ($v->caja->estado !== 'abierta') {
                throw new RuntimeException('No se puede corregir la venta porque su caja original ya está cerrada.', 409);
            }
            if ($v->confirmada_en->diffInMinutes(now()) > $plazoMin) {
                throw new RuntimeException("Se excedió el plazo máximo de corrección ({$plazoMin} minutos desde la confirmación).", 409);
            }

            $anteriores = [
                'total' => (float) $v->total,
                'metodo_pago_id' => $v->metodo_pago_id,
                'items' => $v->detalles->map(fn ($d) => ['variante_id' => $d->variante_id, 'cantidad' => $d->cantidad, 'precio_unitario' => (float) $d->precio_unitario])->all(),
            ];

            // Conciliar diferencia de stock en el puesto original
            $cantAnteriorPorVar = $v->detalles->pluck('cantidad', 'variante_id')->all();
            $cantNuevaPorVar = collect($data['items'])->pluck('cantidad', 'variante_id')->all();
            $todasVariantes = array_unique(array_merge(array_keys($cantAnteriorPorVar), array_keys($cantNuevaPorVar)));

            foreach ($todasVariantes as $varId) {
                $diff = ($cantNuevaPorVar[$varId] ?? 0) - ($cantAnteriorPorVar[$varId] ?? 0);
                if ($diff === 0) continue;

                $existencia = Existencia::where('puesto_id', $v->puesto_id)->where('variante_id', $varId)->lockForUpdate()->firstOrFail();
                if ($diff > 0 && ($existencia->saldo - $existencia->reservado) < $diff) {
                    throw new RuntimeException("Stock insuficiente para ampliar cantidad de variante {$varId}.", 409);
                }
                $existencia->saldo -= $diff; // si diff < 0, devuelve unidades al puesto original
                $existencia->save();

                MovimientoInventario::create([
                    'variante_id' => $varId,
                    'puesto_id' => $v->puesto_id,
                    'tipo' => 'correccion_venta',
                    'cantidad' => -$diff,
                    'saldo_posterior' => $existencia->saldo,
                    'origen_logico' => 'correccion',
                    'referencia_id' => $v->id,
                    'motivo' => $data['motivo'],
                    'responsable_id' => $admin->id,
                    'registrado_en' => now(),
                ]);
                $this->alertas->evaluarDisponibilidad($existencia);
            }

            $calculo = $this->distribuirDescuento($data['items'], $data['tipo_beneficio'] ?? 'ninguno', (float) ($data['valor_beneficio'] ?? 0));
            $metodo = MetodoPago::findOrFail($data['metodo_pago_id']);

            $v->detalles()->delete();
            foreach ($calculo['lineas'] as $linea) {
                $var = Variante::with('producto')->findOrFail($linea['variante_id']);
                VentaDetalle::create([
                    'venta_id' => $v->id,
                    'variante_id' => $var->id,
                    'cantidad' => $linea['cantidad'],
                    'precio_sugerido' => $var->producto->precio_sugerido,
                    'precio_unitario' => $linea['precio_unitario'],
                    'descuento_linea' => $linea['descuento_linea'],
                    'subtotal_neto' => $linea['subtotal_neto'],
                    'costo_unitario_historico' => $var->costoVigente()?->costo_unitario,
                ]);
            }

            $v->update([
                'metodo_pago_id' => $metodo->id,
                'metodo_pago_nombre' => $metodo->nombre,
                'subtotal' => $calculo['subtotal'],
                'descuento_total' => $calculo['descuento_total'],
                'total' => $calculo['total'],
            ]);

            $nuevaVersion = $v->nota->version_actual + 1;
            $snapshot = $this->armarSnapshotNota($v->fresh(['detalles.variante.producto', 'puesto', 'usuario', 'cliente']), $v->nota->correlativo, $nuevaVersion);
            $v->nota->update(['version_actual' => $nuevaVersion, 'contenido_snapshot' => $snapshot]);
            NotaVentaVersion::create([
                'nota_venta_id' => $v->nota->id,
                'version' => $nuevaVersion,
                'contenido_snapshot' => $snapshot,
                'generada_en' => now(),
            ]);

            VentaCorreccion::create([
                'venta_id' => $v->id,
                'responsable_id' => $admin->id,
                'motivo' => $data['motivo'],
                'valores_anteriores' => $anteriores,
                'valores_nuevos' => ['total' => $calculo['total'], 'metodo_pago_id' => $metodo->id, 'items' => $data['items']],
                'version_nota' => $nuevaVersion,
                'corregida_en' => now(),
            ]);

            $this->seguridad->registrarAuditoria('correccion', 'corregir_venta', $admin->id, $v->puesto_id, 'venta', $v->id, [
                'motivo' => $data['motivo'], 'version_nota' => $nuevaVersion
            ]);

            return $v->fresh(['detalles.variante.producto', 'nota', 'correcciones']);
        });
    }

    private function armarSnapshotNota(Venta $venta, string $correlativo, int $version): array
    {
        return [
            'tienda' => "Tienda Angela's",
            'correlativo' => $correlativo,
            'version' => $version,
            'fecha' => $venta->confirmada_en->format('Y-m-d H:i:s'),
            'puesto' => $venta->puesto->nombre,
            'responsable' => $venta->usuario->nombre,
            'metodo_pago' => $venta->metodo_pago_nombre,
            'cliente' => $venta->cliente ? ['nombre' => $venta->cliente->nombre, 'contacto' => $venta->cliente->contacto] : null,
            'items' => $venta->detalles->map(fn ($d) => [
                'producto' => $d->variante->producto->nombre,
                'talla' => $d->variante->talla,
                'color' => $d->variante->color,
                'cantidad' => $d->cantidad,
                'precio_unitario' => (float) $d->precio_unitario,
                'descuento' => (float) $d->descuento_linea,
                'subtotal_neto' => (float) $d->subtotal_neto,
            ])->all(),
            'subtotal' => (float) $venta->subtotal,
            'descuento_total' => (float) $venta->descuento_total,
            'total' => (float) $venta->total,
        ];
    }
}
