<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class TransferenciaDetalle extends Model {
    protected $fillable = ['transferencia_id', 'variante_id', 'cantidad_solicitada', 'cantidad_recibida'];
    public function variante() { return $this->belongsTo(Variante::class); }
}
