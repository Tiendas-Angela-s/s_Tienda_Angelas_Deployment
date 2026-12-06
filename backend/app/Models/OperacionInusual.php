<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class OperacionInusual extends Model {
    protected $table = 'operaciones_inusuales';
    protected $fillable = ['venta_id', 'puesto_id', 'responsable_id', 'importe', 'motivo', 'registrada_en'];
    protected $casts = ['importe' => 'decimal:2', 'registrada_en' => 'datetime'];
    public function puesto() { return $this->belongsTo(Puesto::class); }
    public function responsable() { return $this->belongsTo(User::class, 'responsable_id'); }
}
