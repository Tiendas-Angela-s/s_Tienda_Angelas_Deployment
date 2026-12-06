<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model {
    protected $fillable = [
        'codigo', 'nombre', 'descripcion', 'categoria_id', 'modelo',
        'material', 'temporada', 'precio_sugerido', 'precio_minimo', 'precio_maximo', 'activo'
    ];
    protected $casts = [
        'precio_sugerido' => 'decimal:2',
        'precio_minimo' => 'decimal:2',
        'precio_maximo' => 'decimal:2',
        'activo' => 'boolean',
    ];
    public function categoria() { return $this->belongsTo(Categoria::class); }
    public function variantes() { return $this->hasMany(Variante::class); }
    public function proveedores() { return $this->belongsToMany(Proveedor::class, 'producto_proveedor')->withPivot('precio_acordado'); }
}
