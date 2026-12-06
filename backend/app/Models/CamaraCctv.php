<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CamaraCctv extends Model {
    protected $table = 'camaras_cctv';
    protected $fillable = ['puesto_id', 'nombre', 'url_visor', 'mecanismo', 'activa'];
    protected $casts = ['activa' => 'boolean'];
    public function puesto() { return $this->belongsTo(Puesto::class); }
}
