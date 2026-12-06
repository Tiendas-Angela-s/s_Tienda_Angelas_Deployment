<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class VentaDetalle extends Model {
    protected $fillable = [
        'venta_id', 'variante_id', 'cantidad', 'precio_sugerido', 'precio_unitario',
        'descuento_linea', 'subtotal_neto', 'costo_unitario_historico', 'precio_fuera_rango'
    ];
    protected $casts = [
        'precio_sugerido' => 'decimal:2',
        'precio_unitario' => 'decimal:2',
        'descuento_linea' => 'decimal:2',
        'subtotal_neto' => 'decimal:2',
        'costo_unitario_historico' => 'decimal:2',
        'precio_fuera_rango' => 'boolean',
    ];
    public function variante() { return $this->belongsTo(Variante::class); }
}
