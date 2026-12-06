<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class NotaVentaVersion extends Model {
    public $timestamps = false;
    protected $table = 'nota_venta_versiones';
    protected $fillable = ['nota_venta_id', 'version', 'contenido_snapshot', 'generada_en'];
    protected $casts = ['contenido_snapshot' => 'array', 'generada_en' => 'datetime'];
}
