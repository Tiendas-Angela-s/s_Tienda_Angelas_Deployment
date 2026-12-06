<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class VentaCorreccion extends Model {
    protected $table = 'venta_correcciones';
    protected $fillable = ['venta_id', 'responsable_id', 'motivo', 'valores_anteriores', 'valores_nuevos', 'version_nota', 'corregida_en'];
    protected $casts = ['valores_anteriores' => 'array', 'valores_nuevos' => 'array', 'corregida_en' => 'datetime'];
}
