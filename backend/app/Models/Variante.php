<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Variante extends Model {
    protected $fillable = ['producto_id', 'sku', 'talla', 'color', 'activo'];
    protected $casts = ['activo' => 'boolean'];
    public function producto() { return $this->belongsTo(Producto::class); }
    public function existencias() { return $this->hasMany(Existencia::class); }
    public function costos() { return $this->hasMany(CostoVariante::class)->orderByDesc('vigente_desde'); }
    public function costoVigente(): ?CostoVariante {
        return $this->costos()->where('vigente_desde', '<=', now()->toDateString())->first();
    }
}
