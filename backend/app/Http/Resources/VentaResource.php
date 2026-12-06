<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VentaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $esAdmin = $request->user()?->esAdmin();
        return [
            'id' => $this->id,
            'clave_operacion' => $this->clave_operacion,
            'correlativo' => $this->nota?->correlativo,
            'puesto' => $this->puesto?->nombre,
            'vendedora' => $this->usuario?->nombre,
            'metodo_pago' => $this->metodo_pago_nombre,
            'tipo_beneficio' => $this->tipo_beneficio,
            'subtotal' => (float) $this->subtotal,
            'descuento_total' => (float) $this->descuento_total,
            'total' => (float) $this->total,
            'tiene_precio_inusual' => $this->tiene_precio_inusual,
            'confirmada_en' => $this->confirmada_en?->toIso8601String(),
            'cliente' => $this->cliente ? [
                'nombre' => $this->cliente->nombre,
                'contacto' => $this->cliente->contacto,
            ] : null,
            'detalles' => $this->detalles->map(fn ($d) => array_filter([
                'variante_id' => $d->variante_id,
                'sku' => $d->variante?->sku,
                'producto' => $d->variante?->producto?->nombre,
                'talla' => $d->variante?->talla,
                'color' => $d->variante?->color,
                'cantidad' => $d->cantidad,
                'precio_unitario' => (float) $d->precio_unitario,
                'descuento_linea' => (float) $d->descuento_linea,
                'subtotal_neto' => (float) $d->subtotal_neto,
                'costo_unitario_historico' => $esAdmin ? (float) $d->costo_unitario_historico : null,
            ], fn ($v) => $v !== null)),
        ];
    }
}
