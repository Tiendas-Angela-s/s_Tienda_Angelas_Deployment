<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class IntentoFallido extends Model {
    public $timestamps = false;
    protected $table = 'intentos_fallidos';
    protected $fillable = ['identificador', 'ip_origen', 'motivo', 'registrado_en'];
    protected $casts = ['registrado_en' => 'datetime'];
}
