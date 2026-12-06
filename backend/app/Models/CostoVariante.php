<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CostoVariante extends Model {
    protected $table = 'costos_variantes';
    protected $fillable = ['variante_id', 'costo_unitario', 'vigente_desde', 'registrado_por'];
    protected $casts = ['costo_unitario' => 'decimal:2', 'vigente_desde' => 'date'];
}
