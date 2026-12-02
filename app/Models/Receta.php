<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Paciente;
use App\Models\Consulta;
use App\Models\RecetaDetalle;

class Receta extends Model
{
    protected $table = 'recetas';
    public $timestamps = false;

protected $fillable = [
    'consulta_id',
    'doctor_id',
    'paciente_id',
    'farmacia_id',
    'folio',
    'estado',
    'creado_en'
];

    protected static function booted(): void
    {
        static::created(function (self $receta): void {
            if (empty($receta->folio)) {
                $receta->folio = 'REC-' . str_pad((string) $receta->id, 6, '0', STR_PAD_LEFT);
                $receta->saveQuietly();
            }
        });
    }

    public function detalles()
    {
        return $this->hasMany(RecetaDetalle::class);
    }

    public function paciente()
    {
        return $this->belongsTo(Paciente::class);
    }

    public function consulta()
    {
        return $this->belongsTo(Consulta::class);
    }

    public function doctor()
{
    return $this->belongsTo(\App\Models\Doctor::class, 'doctor_id');
}
}