<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Role extends Model {
    protected $fillable = ['codigo', 'nombre', 'es_sistema', 'activo'];
    public function permisos() { return $this->belongsToMany(Permiso::class, 'role_permiso'); }
    public function users() { return $this->hasMany(User::class); }
}
