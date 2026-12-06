<?php

namespace App\Services;

use App\Models\CostoVariante;
use App\Models\Producto;
use App\Models\User;
use App\Models\Variante;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MercaderiaService
{
    public function __construct(private SeguridadService $seguridad) {}

    // CU-001 / FRQ-01, FRQ-02
    public function registrarProducto(User $admin, array $data): Producto
    {
        if (isset($data['precio_minimo'], $data['precio_maximo']) && $data['precio_minimo'] > $data['precio_maximo']) {
            throw new RuntimeException('El precio mínimo no puede exceder al precio máximo (FRQ-84).', 422);
        }

        return DB::transaction(function () use ($admin, $data) {
            $producto = Producto::create($data);
            foreach ($data['variantes'] ?? [] as $v) {
                $variante = Variante::create([
                    'producto_id' => $producto->id,
                    'sku' => $v['sku'],
                    'talla' => $v['talla'],
                    'color' => $v['color'],
                ]);
                if (isset($v['costo_unitario'])) {
                    CostoVariante::create([
                        'variante_id' => $variante->id,
                        'costo_unitario' => $v['costo_unitario'],
                        'vigente_desde' => $v['vigente_desde'] ?? now()->toDateString(),
                        'registrado_por' => $admin->id,
                    ]);
                }
            }
            $this->seguridad->registrarAuditoria('mercaderia', 'registrar_producto', $admin->id, null, 'producto', $producto->id);
            return $producto->load('variantes');
        });
    }

    // CU-001 A3 / FRQ-08: Clonar producto SIN arrastrar existencias ni historial
    public function clonarProducto(User $admin, Producto $original, string $nuevoCodigo, ?string $nuevoNombre = null): Producto
    {
        return DB::transaction(function () use ($admin, $original, $nuevoCodigo, $nuevoNombre) {
            $copia = $original->replicate();
            $copia->codigo = $nuevoCodigo;
            $copia->nombre = $nuevoNombre ?? ($original->nombre . ' (Copia)');
            $copia->save();

            foreach ($original->variantes as $var) {
                Variante::create([
                    'producto_id' => $copia->id,
                    'sku' => "{$nuevoCodigo}-{$var->talla}-" . strtoupper(substr($var->color, 0, 3)),
                    'talla' => $var->talla,
                    'color' => $var->color,
                ]);
            }

            $this->seguridad->registrarAuditoria('mercaderia', 'clonar_producto', $admin->id, null, 'producto', $copia->id, [
                'origen_id' => $original->id,
            ]);
            return $copia->load('variantes');
        });
    }

    // CU-007 / FRQ-13, FRQ-84
    public function actualizarCostoYRango(User $admin, Producto $producto, array $data): Producto
    {
        if (isset($data['precio_minimo'], $data['precio_maximo']) && $data['precio_minimo'] > $data['precio_maximo']) {
            throw new RuntimeException('El precio mínimo no puede ser mayor que el precio máximo.', 422);
        }

        return DB::transaction(function () use ($admin, $producto, $data) {
            $producto->update([
                'precio_minimo' => $data['precio_minimo'] ?? $producto->precio_minimo,
                'precio_maximo' => $data['precio_maximo'] ?? $producto->precio_maximo,
            ]);

            if (!empty($data['variante_id']) && isset($data['costo_unitario'])) {
                CostoVariante::create([
                    'variante_id' => $data['variante_id'],
                    'costo_unitario' => $data['costo_unitario'],
                    'vigente_desde' => $data['vigente_desde'] ?? now()->toDateString(),
                    'registrado_por' => $admin->id,
                ]);
            }

            $this->seguridad->registrarAuditoria('mercaderia', 'configurar_costo_rango', $admin->id, null, 'producto', $producto->id);
            return $producto->fresh('variantes.costos');
        });
    }
}
