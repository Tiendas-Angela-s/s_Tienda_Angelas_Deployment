<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MovimientoCaja extends Model {
    protected $table = 'movimientos_caja';
    protected $fillable = [
        'caja_id', 'puesto_id', 'metodo_pago_id', 'tipo', 'clasificacion',
        'concepto', 'importe', 'usuario_id', 'registrado_en'
    ];
    protected $casts = ['importe' => 'decimal:2', 'registrado_en' => 'datetime'];
    public function metodoPago() { return $this->belongsTo(MetodoPago::class); }
}
