<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Existencia extends Model {
    protected $fillable = ['variante_id', 'puesto_id', 'saldo', 'reservado', 'primer_ingreso_en', 'ultima_venta_en'];
    protected $casts = ['primer_ingreso_en' => 'datetime', 'ultima_venta_en' => 'datetime'];
    protected $appends = ['disponible'];
    public function getDisponibleAttribute(): int { return max(0, $this->saldo - $this->reservado); }
    public function variante() { return $this->belongsTo(Variante::class); }
    public function puesto() { return $this->belongsTo(Puesto::class); }
}
