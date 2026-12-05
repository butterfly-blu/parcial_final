<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabla de la base ms_rutas
class Programacion extends Model
{
    protected $connection = 'rutas';
    protected $table = 'programaciones_viajes';
}