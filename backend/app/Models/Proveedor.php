<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model {
    protected $table = 'proveedores';
    protected $fillable = ['nombre', 'ruc_o_doc', 'contacto', 'condiciones_pago', 'notas_precios', 'activo'];
    public function productos() { return $this->belongsToMany(Producto::class, 'producto_proveedor')->withPivot('precio_acordado'); }
}
