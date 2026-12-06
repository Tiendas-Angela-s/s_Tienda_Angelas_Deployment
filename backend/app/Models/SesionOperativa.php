<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class SesionOperativa extends Model {
    protected $table = 'sesiones_operativas';
    protected $fillable = ['user_id', 'puesto_id', 'token_hash', 'estado', 'iniciada_en', 'finalizada_en'];
    protected $casts = ['iniciada_en' => 'datetime', 'finalizada_en' => 'datetime'];
    public function user() { return $this->belongsTo(User::class); }
    public function puesto() { return $this->belongsTo(Puesto::class); }
}
