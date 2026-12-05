<?php

namespace App\Controllers;

use App\Models\Conductor;
use App\Models\Programacion;
use App\Models\Ruta;
use App\Models\Vehiculo;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class ProgramacionesController
{
    const OBLIGATORIOS = [
        'conductor_id', 'vehiculo_id', 'ruta_id',
        'fecha_salida', 'hora_salida', 'fecha_estimada_llegada',
    ];

    // Estados en los que el viaje "ocupa" al conductor y al vehículo
    const ESTADOS_ACTIVOS = ['programado', 'en_transito', 'retrasado'];

    const RELACIONES = ['ruta', 'conductor', 'vehiculo'];

    // Listar con filtros opcionales: estado, fecha, conductor_id, vehiculo_id
    function all(array $filtros): Collection
    {
        $query = Programacion::with(self::RELACIONES);

        if (!empty($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }

        if (!empty($filtros['fecha'])) {
            $query->where('fecha_salida', $filtros['fecha']);
        }

        if (!empty($filtros['conductor_id'])) {
            $query->where('conductor_id', $filtros['conductor_id']);
        }

        if (!empty($filtros['vehiculo_id'])) {
            $query->where('vehiculo_id', $filtros['vehiculo_id']);
        }

        return $query->orderBy('fecha_salida', 'desc')->orderBy('hora_salida', 'desc')->get();
    }

    function find_by_id(int $id): Programacion|null
    {
        return Programacion::with(self::RELACIONES)->find($id);
    }

    function create(array $data): Programacion
    {
        $data = $this->validar($data);

        $programacion = new Programacion();
        $programacion->fill($data);
        $programacion->estado = 'programado';
        $programacion->save();

        return $programacion->load(self::RELACIONES);
    }

    function update(int $id, array $data): Programacion
    {
        $programacion = Programacion::find($id);
        if (empty($programacion)) {
            throw new Exception("Programación no encontrada", 404);
        }

        if ($programacion->estado !== 'programado') {
            throw new Exception("Solo se pueden editar viajes en estado programado (estado actual: {$programacion->estado})", 400);
        }

        // El estado no se cambia por aquí
        unset($data['estado']);
        $data = array_merge($programacion->only(array_merge(self::OBLIGATORIOS, ['observaciones'])), $data);
        $data = $this->validar($data, $id);

        $programacion->fill($data);
        $programacion->save();

        return $programacion->load(self::RELACIONES);
    }

    function cancelar(int $id): Programacion
    {
        $programacion = Programacion::find($id);
        if (empty($programacion)) {
            throw new Exception("Programación no encontrada", 404);
        }

        if ($programacion->estado !== 'programado') {
            throw new Exception("Solo se pueden cancelar viajes en estado programado (estado actual: {$programacion->estado})", 400);
        }

        $programacion->estado = 'cancelado';
        $programacion->save();

        return $programacion->load(self::RELACIONES);
    }

    // ---------------- Validaciones ----------------

    private function validar(array $data, ?int $excluir_id = null): array
    {
        foreach (self::OBLIGATORIOS as $campo) {
            if (!isset($data[$campo]) || trim((string) $data[$campo]) === '') {
                throw new Exception("El campo $campo es obligatorio", 400);
            }
        }

        // Fechas y hora
        foreach (['fecha_salida', 'fecha_estimada_llegada'] as $campo) {
            $fecha = \DateTime::createFromFormat('Y-m-d', $data[$campo]);
            if (!$fecha || $fecha->format('Y-m-d') !== $data[$campo]) {
                throw new Exception("El campo $campo debe tener el formato AAAA-MM-DD", 400);
            }
        }

        if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $data['hora_salida'])) {
            throw new Exception("La hora de salida debe tener el formato HH:MM", 400);
        }
        $data['hora_salida'] = substr($data['hora_salida'] . ':00', 0, 8);

        if ($data['fecha_salida'] < date('Y-m-d')) {
            throw new Exception("La fecha de salida no puede ser anterior a hoy", 400);
        }

        if ($data['fecha_estimada_llegada'] < $data['fecha_salida']) {
            throw new Exception("La fecha estimada de llegada no puede ser anterior a la fecha de salida", 400);
        }

        // Ruta
        if (empty(Ruta::find($data['ruta_id']))) {
            throw new Exception("La ruta seleccionada no existe", 400);
        }

        // Conductor
        $conductor = Conductor::find($data['conductor_id']);
        if (empty($conductor)) {
            throw new Exception("El conductor seleccionado no existe", 400);
        }

        $nombre = $conductor->nombres . ' ' . $conductor->apellidos;

        if ($conductor->estado === 'inactivo') {
            throw new Exception("No se puede asignar al conductor $nombre porque está inactivo", 400);
        }

        if ($conductor->fecha_vencimiento_licencia < $data['fecha_estimada_llegada']) {
            throw new Exception("La licencia del conductor $nombre vence el {$conductor->fecha_vencimiento_licencia}, antes de terminar el viaje", 400);
        }

        // Vehículo
        $vehiculo = Vehiculo::find($data['vehiculo_id']);
        if (empty($vehiculo)) {
            throw new Exception("El vehículo seleccionado no existe", 400);
        }

        if (in_array($vehiculo->estado, ['mantenimiento', 'inactivo'])) {
            throw new Exception("No se puede asignar el vehículo {$vehiculo->placa} porque está en estado {$vehiculo->estado}", 400);
        }

        // Disponibilidad: que no tengan otro viaje activo en fechas que se crucen
        if ($this->ocupado('conductor_id', $data['conductor_id'], $data, $excluir_id)) {
            throw new Exception("El conductor $nombre ya tiene un viaje asignado en esas fechas", 409);
        }

        if ($this->ocupado('vehiculo_id', $data['vehiculo_id'], $data, $excluir_id)) {
            throw new Exception("El vehículo {$vehiculo->placa} ya tiene un viaje asignado en esas fechas", 409);
        }

        $campos = array_intersect_key($data, array_flip(array_merge(self::OBLIGATORIOS, ['observaciones'])));
        if (isset($campos['observaciones']) && $campos['observaciones'] === '') {
            $campos['observaciones'] = null;
        }
        return $campos;
    }

    private function ocupado(string $campo, $valor, array $data, ?int $excluir_id): bool
    {
        $query = Programacion::where($campo, $valor)
            ->whereIn('estado', self::ESTADOS_ACTIVOS)
            ->where('fecha_salida', '<=', $data['fecha_estimada_llegada'])
            ->where('fecha_estimada_llegada', '>=', $data['fecha_salida']);

        if ($excluir_id !== null) {
            $query->where('id', '!=', $excluir_id);
        }

        return $query->exists();
    }
}