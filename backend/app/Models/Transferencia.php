<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Transferencia extends Model {
    protected $fillable = [
        'codigo', 'puesto_origen_id', 'puesto_destino_id', 'responsable_origen_id',
        'responsable_recepcion_id', 'estado', 'motivo_incidencia', 'resuelto_por', 'confirmada_en'
    ];
    protected $casts = ['confirmada_en' => 'datetime'];
    public function detalles() { return $this->hasMany(TransferenciaDetalle::class); }
    public function puestoOrigen() { return $this->belongsTo(Puesto::class, 'puesto_origen_id'); }
    public function puestoDestino() { return $this->belongsTo(Puesto::class, 'puesto_destino_id'); }
    public function responsableOrigen() { return $this->belongsTo(User::class, 'responsable_origen_id'); }
    public function responsableRecepcion() { return $this->belongsTo(User::class, 'responsable_recepcion_id'); }
}
