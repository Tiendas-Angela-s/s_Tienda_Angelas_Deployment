<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Venta extends Model {
    protected $fillable = [
        'clave_operacion', 'puesto_id', 'sesion_operativa_id', 'caja_id', 'usuario_id',
        'metodo_pago_id', 'metodo_pago_nombre', 'cliente_id', 'promocion_id',
        'tipo_beneficio', 'valor_beneficio', 'subtotal', 'descuento_total', 'total',
        'tiene_precio_inusual', 'confirmada_en'
    ];
    protected $casts = [
        'subtotal' => 'decimal:2',
        'descuento_total' => 'decimal:2',
        'total' => 'decimal:2',
        'tiene_precio_inusual' => 'boolean',
        'confirmada_en' => 'datetime',
    ];
    public function detalles() { return $this->hasMany(VentaDetalle::class); }
    public function nota() { return $this->hasOne(NotaVenta::class); }
    public function correcciones() { return $this->hasMany(VentaCorreccion::class); }
    public function puesto() { return $this->belongsTo(Puesto::class); }
    public function usuario() { return $this->belongsTo(User::class); }
    public function caja() { return $this->belongsTo(Caja::class); }
    public function cliente() { return $this->belongsTo(Cliente::class); }
}
