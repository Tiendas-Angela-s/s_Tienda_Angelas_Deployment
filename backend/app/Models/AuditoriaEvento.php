<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class AuditoriaEvento extends Model {
    public $timestamps = false;
    protected $table = 'auditoria_eventos';
    protected $fillable = ['tipo', 'operacion', 'usuario_id', 'puesto_id', 'referencia_tipo', 'referencia_id', 'detalle', 'ocurrido_en'];
    protected $casts = ['detalle' => 'array', 'ocurrido_en' => 'datetime'];
}
