<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MovimientoInventario extends Model {
    public $timestamps = false;
    protected $table = 'movimientos_inventario';
    protected $fillable = [
        'variante_id', 'puesto_id', 'tipo', 'cantidad', 'saldo_posterior',
        'origen_logico', 'referencia_id', 'motivo', 'responsable_id', 'registrado_en'
    ];
    protected $casts = ['registrado_en' => 'datetime'];
    public function variante() { return $this->belongsTo(Variante::class); }
    public function puesto() { return $this->belongsTo(Puesto::class); }
    public function responsable() { return $this->belongsTo(User::class, 'responsable_id'); }
}
