<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\MetodoPago;
use App\Models\Promocion;
use App\Models\Puesto;
use App\Models\SesionOperativa;
use App\Models\StockMinimo;
use App\Models\Transferencia;
use App\Models\User;
use RuntimeException;

class ConfiguracionService
{
    public function __construct(private SeguridadService $seguridad) {}

    // CU-029 A2 / FRQ-72 / PA-29: Impedir desactivar puesto con caja abierta, sesión o transferencia activa
    public function desactivarPuesto(User $admin, Puesto $puesto): Puesto
    {
        if (SesionOperativa::where('puesto_id', $puesto->id)->where('estado', 'activa')->exists()) {
            throw new RuntimeException('No se puede desactivar el puesto: existen sesiones operativas activas.', 409);
        }
        if (Caja::where('puesto_id', $puesto->id)->where('estado', 'abierta')->exists()) {
            throw new RuntimeException('No se puede desactivar el puesto: existe una caja abierta.', 409);
        }
        $trActiva = Transferencia::where(fn ($q) => $q->where('puesto_origen_id', $puesto->id)->orWhere('puesto_destino_id', $puesto->id))
            ->whereIn('estado', ['pendiente', 'en_revision'])
            ->exists();
        if ($trActiva) {
            throw new RuntimeException('No se puede desactivar el puesto: existen transferencias pendientes o en revisión.', 409);
        }

        $puesto->update(['activo' => false]);
        $this->seguridad->registrarAuditoria('configuracion', 'desactivar_puesto', $admin->id, $puesto->id, 'puesto', $puesto->id);
        return $puesto->fresh();
    }

    // CU-045 / FRQ-85 / PA-45
    public function crearPromocion(User $admin, array $data): Promocion
    {
        if ($data['fecha_inicio'] > $data['fecha_fin']) {
            throw new RuntimeException('El rango de fechas de la promoción es inválido.', 422);
        }
        if ($data['tipo'] === 'porcentaje' && ($data['valor'] <= 0 || $data['valor'] > 100)) {
            throw new RuntimeException('El porcentaje de promoción debe estar entre 1% y 100%.', 422);
        }
        $promo = Promocion::create($data);
        $this->seguridad->registrarAuditoria('configuracion', 'crear_promocion', $admin->id, null, 'promocion', $promo->id);
        return $promo;
    }

    public function guardarStockMinimo(User $admin, array $data): StockMinimo
    {
        if ((int) $data['cantidad_minima'] <= 0) {
            throw new RuntimeException('El stock mínimo debe ser un entero positivo.', 422);
        }
        $min = StockMinimo::updateOrCreate([
            'nivel' => $data['nivel'],
            'variante_id' => $data['variante_id'] ?? null,
            'producto_id' => $data['producto_id'] ?? null,
            'categoria_id' => $data['categoria_id'] ?? null,
        ], ['cantidad_minima' => (int) $data['cantidad_minima']]);

        $this->seguridad->registrarAuditoria('configuracion', 'stock_minimo', $admin->id, null, 'stock_minimo', $min->id);
        return $min;
    }

    public function desactivarMetodoPago(User $admin, MetodoPago $metodo): MetodoPago
    {
        $metodo->update(['activo' => false]);
        $this->seguridad->registrarAuditoria('configuracion', 'desactivar_metodo_pago', $admin->id, null, 'metodo_pago', $metodo->id);
        return $metodo->fresh();
    }
}
