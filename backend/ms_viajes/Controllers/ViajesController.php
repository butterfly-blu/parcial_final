<?php

namespace App\Controllers;

use App\Models\Conductor;
use App\Models\Programacion;
use App\Models\Seguimiento;
use App\Models\Vehiculo;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class ViajesController
{
    // Estados de un viaje que ya inició y no ha terminado
    const EN_CURSO = ['en_transito', 'retrasado'];

    function seguimientos(int $id): Collection
    {
        $this->buscar_viaje($id);

        return Seguimiento::where('programacion_viaje_id', $id)
            ->orderBy('fecha')->orderBy('hora')->orderBy('id')
            ->get();
    }

    function iniciar(int $id, string $novedad): Seguimiento
    {
        $viaje = $this->buscar_viaje($id);

        if ($viaje->estado === 'cancelado') {
            throw new Exception("No se puede iniciar un viaje cancelado", 400);
        }

        if ($viaje->estado !== 'programado') {
            throw new Exception("El viaje no se puede iniciar porque está en estado {$viaje->estado}", 400);
        }

        $conductor = Conductor::find($viaje->conductor_id);
        if (empty($conductor) || $conductor->estado === 'inactivo') {
            throw new Exception("No se puede iniciar: el conductor asignado no existe o está inactivo", 400);
        }
        if ($conductor->estado === 'en_ruta') {
            throw new Exception("No se puede iniciar: el conductor {$conductor->nombres} {$conductor->apellidos} ya está en ruta en otro viaje", 409);
        }

        $vehiculo = Vehiculo::find($viaje->vehiculo_id);
        if (empty($vehiculo) || in_array($vehiculo->estado, ['mantenimiento', 'inactivo'])) {
            throw new Exception("No se puede iniciar: el vehículo asignado no existe o está en mantenimiento o inactivo", 400);
        }
        if ($vehiculo->estado === 'en_ruta') {
            throw new Exception("No se puede iniciar: el vehículo {$vehiculo->placa} ya está en ruta en otro viaje", 409);
        }

        $viaje->estado = 'en_transito';
        $viaje->save();

        $conductor->estado = 'en_ruta';
        $conductor->save();

        $vehiculo->estado = 'en_ruta';
        $vehiculo->save();

        return $this->registrar($viaje, $novedad !== '' ? $novedad : 'Inicio del viaje');
    }

    function novedad(int $id, string $estado, string $novedad): Seguimiento
    {
        $viaje = $this->buscar_viaje($id);
        $this->validar_en_curso($viaje, "registrar novedades en");

        if ($novedad === '') {
            throw new Exception("La novedad es obligatoria", 400);
        }

        $estado = $estado !== '' ? $estado : $viaje->estado;
        if (!in_array($estado, self::EN_CURSO)) {
            throw new Exception("Estado inválido. Durante el viaje solo se permite: en_transito o retrasado (para terminarlo use finalizar)", 400);
        }

        if ($estado !== $viaje->estado) {
            $viaje->estado = $estado;
            $viaje->save();
        }

        return $this->registrar($viaje, $novedad);
    }

    function finalizar(int $id, string $novedad): Seguimiento
    {
        $viaje = $this->buscar_viaje($id);
        $this->validar_en_curso($viaje, "finalizar");

        $viaje->estado = 'finalizado';
        $viaje->save();

        // El conductor y el vehículo quedan disponibles otra vez
        $conductor = Conductor::find($viaje->conductor_id);
        if ($conductor && $conductor->estado === 'en_ruta') {
            $conductor->estado = 'disponible';
            $conductor->save();
        }

        $vehiculo = Vehiculo::find($viaje->vehiculo_id);
        if ($vehiculo && $vehiculo->estado === 'en_ruta') {
            $vehiculo->estado = 'disponible';
            $vehiculo->save();
        }

        return $this->registrar($viaje, $novedad !== '' ? $novedad : 'Viaje finalizado');
    }

    // Utilidades

    private function buscar_viaje(int $id): Programacion
    {
        $viaje = Programacion::find($id);
        if (empty($viaje)) {
            throw new Exception("Viaje no encontrado", 404);
        }
        return $viaje;
    }

    private function validar_en_curso(Programacion $viaje, string $accion): void
    {
        if ($viaje->estado === 'programado') {
            throw new Exception("No se puede $accion un viaje que no ha iniciado", 400);
        }

        if (!in_array($viaje->estado, self::EN_CURSO)) {
            throw new Exception("No se puede $accion un viaje {$viaje->estado}", 400);
        }
    }

    private function registrar(Programacion $viaje, string $novedad): Seguimiento
    {
        $seguimiento = new Seguimiento();
        $seguimiento->fill([
            'programacion_viaje_id' => $viaje->id,
            'fecha' => date('Y-m-d'),
            'hora' => date('H:i:s'),
            'estado' => $viaje->estado,
            'novedad' => $novedad,
        ]);
        $seguimiento->save();

        return $seguimiento;
    }
}