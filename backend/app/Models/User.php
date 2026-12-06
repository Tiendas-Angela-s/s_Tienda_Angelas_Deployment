<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable {
    use HasApiTokens;
    protected $fillable = ['nombre', 'email', 'password', 'role_id', 'activo', 'bloqueado_hasta'];
    protected $hidden = ['password'];
    protected $casts = ['activo' => 'boolean', 'bloqueado_hasta' => 'datetime'];

    public function role() { return $this->belongsTo(Role::class); }
    public function puestosAutorizados() { return $this->belongsToMany(Puesto::class, 'user_puesto'); }
    public function sesionesOperativas() { return $this->hasMany(SesionOperativa::class); }
    public function esAdmin(): bool { return $this->role?->codigo === 'admin'; }
    public function tienePermiso(string $codigo): bool {
        return $this->role && $this->role->permisos()->where('codigo', $codigo)->exists();
    }
}
