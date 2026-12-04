<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Programacion extends Model
{
    protected $table = 'programaciones_viajes';

    protected $fillable = [
        'conductor_id', 'vehiculo_id', 'ruta_id', 'fecha_salida',
        'hora_salida', 'fecha_estimada_llegada', 'observaciones', 'estado',
    ];

    function ruta()
    {
        return $this->belongsTo(Ruta::class, 'ruta_id');
    }

    // Eloquent hace una consulta aparte en la base de cada modelo
    function conductor()
    {
        return $this->belongsTo(Conductor::class, 'conductor_id');
    }

    function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id');
    }
}