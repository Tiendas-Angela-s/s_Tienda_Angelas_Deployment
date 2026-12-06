<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class AtributoValor extends Model {
    protected $table = 'atributo_valores';
    protected $fillable = ['atributo_id', 'valor', 'activo'];
    public function atributo() { return $this->belongsTo(Atributo::class); }
}
