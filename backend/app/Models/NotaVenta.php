<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class NotaVenta extends Model {
    protected $table = 'notas_venta';
    protected $fillable = ['venta_id', 'correlativo', 'version_actual', 'contenido_snapshot'];
    protected $casts = ['contenido_snapshot' => 'array'];
    public function versiones() { return $this->hasMany(NotaVentaVersion::class); }
}
