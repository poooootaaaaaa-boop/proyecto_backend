<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Inventario;

class Medicamento extends Model
{
    protected $table = 'medicamentos';

    protected $fillable = [
        'nombre',
        'sustancia_activa',
        'concentracion',
        'unidad',
        'presentacion',
        'se_vende_por',
        'cantidad_presentacion',
        'requiere_receta',
        'descripcion_general',
        'imagen_url',
        'codigo_interno'
    ];

    public $timestamps = false;

    protected static function booted(): void
    {
        static::created(function (self $medicamento): void {
            if (empty($medicamento->codigo_interno)) {
                $medicamento->codigo_interno = 'PROD' . str_pad((string) $medicamento->id, 3, '0', STR_PAD_LEFT);
                $medicamento->saveQuietly();
            }
        });
    }

    public function inventario()
{
    return $this->hasOne(Inventario::class, 'medicamento_id');
}
}
