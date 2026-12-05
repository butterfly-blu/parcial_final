<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Solo lectura: tabla de la base ms_conductores
class Conductor extends Model
{
    protected $connection = 'conductores';
    protected $table = 'conductores';
}
