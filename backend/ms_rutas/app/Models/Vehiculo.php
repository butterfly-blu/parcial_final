<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Solo lectura: tabla de la base ms_vehiculos
class Vehiculo extends Model
{
    protected $connection = 'vehiculos';
    protected $table = 'vehiculos';
}