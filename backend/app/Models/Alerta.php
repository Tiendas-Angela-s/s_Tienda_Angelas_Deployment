<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Alerta extends Model {
    protected $fillable = ['tipo', 'puesto_id', 'producto_id', 'variante_id', 'prioridad_talla_clave', 'estado', 'mensaje', 'detectada_en', 'cerrada_en'];
    protected $casts = ['prioridad_talla_clave' => 'boolean', 'detectada_en' => 'datetime', 'cerrada_en' => 'datetime'];
    public function producto() { return $this->belongsTo(Producto::class); }
    public function variante() { return $this->belongsTo(Variante::class); }
    public function puesto() { return $this->belongsTo(Puesto::class); }
}
