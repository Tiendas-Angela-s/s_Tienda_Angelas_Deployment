<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MetodoPago extends Model {
    protected $table = 'metodos_pago';
    protected $fillable = ['nombre', 'es_efectivo', 'activo'];
    protected $casts = ['es_efectivo' => 'boolean', 'activo' => 'boolean'];
}
