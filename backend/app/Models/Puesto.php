<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Puesto extends Model {
    protected $fillable = ['codigo', 'nombre', 'ubicacion', 'activo'];
    protected $casts = ['activo' => 'boolean'];
    public function existencias() { return $this->hasMany(Existencia::class); }
    public function cajas() { return $this->hasMany(Caja::class); }
    public function camaras() { return $this->hasMany(CamaraCctv::class); }
}
