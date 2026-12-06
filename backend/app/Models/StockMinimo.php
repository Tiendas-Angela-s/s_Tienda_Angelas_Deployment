<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class StockMinimo extends Model {
    protected $table = 'stock_minimos';
    protected $fillable = ['nivel', 'variante_id', 'producto_id', 'categoria_id', 'cantidad_minima'];
}
