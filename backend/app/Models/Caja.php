<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Caja extends Model {
    protected $fillable = [
        'puesto_id', 'usuario_apertura_id', 'usuario_cierre_id', 'estado',
        'efectivo_inicial', 'efectivo_esperado', 'efectivo_contado', 'diferencia',
        'observacion_cierre', 'resumen_medios_pago', 'abierta_en', 'cerrada_en'
    ];
    protected $casts = [
        'efectivo_inicial' => 'decimal:2',
        'efectivo_esperado' => 'decimal:2',
        'efectivo_contado' => 'decimal:2',
        'diferencia' => 'decimal:2',
        'resumen_medios_pago' => 'array',
        'abierta_en' => 'datetime',
        'cerrada_en' => 'datetime',
    ];
    public function puesto() { return $this->belongsTo(Puesto::class); }
    public function movimientos() { return $this->hasMany(MovimientoCaja::class); }
    public function ventas() { return $this->hasMany(Venta::class); }
}
