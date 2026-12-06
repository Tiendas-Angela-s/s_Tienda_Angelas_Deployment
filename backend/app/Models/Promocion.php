<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Promocion extends Model {
    protected $table = 'promociones';
    protected $fillable = ['nombre', 'alcance', 'producto_id', 'variante_id', 'tipo', 'valor', 'fecha_inicio', 'fecha_fin', 'activa'];
    protected $casts = ['valor' => 'decimal:2', 'fecha_inicio' => 'date', 'fecha_fin' => 'date', 'activa' => 'boolean'];
}
