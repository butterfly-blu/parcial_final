<?php

namespace App\Controllers;

use App\Models\Vehiculo;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class VehiculosController
{
    const ESTADOS = ['disponible', 'en_ruta', 'mantenimiento', 'inactivo'];

    const CAMPOS = ['placa', 'tipo_vehiculo', 'capacidad_carga', 'modelo', 'marca'];

    // Listar con filtros opcionales: placa, tipo, estado
    function all(array $filtros): Collection
    {
        $query = Vehiculo::query();

        if (!empty($filtros['placa'])) {
            $query->where('placa', 'like', '%' . $filtros['placa'] . '%');
        }

        if (!empty($filtros['tipo'])) {
            $query->where('tipo_vehiculo', 'like', '%' . $filtros['tipo'] . '%');
        }

        if (!empty($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }

        return $query->orderBy('placa')->get();
    }

    function find_by_id(int $id): Vehiculo|null
    {
        return Vehiculo::find($id);
    }

    function create(array $data): Vehiculo
    {
        $data['estado'] = $data['estado'] ?? 'disponible';

        $this->validar($data);
        $data['placa'] = strtoupper($data['placa']);
        $this->validar_placa_unica($data['placa']);

        $vehiculo = new Vehiculo();
        $vehiculo->fill($this->solo_campos($data));
        $vehiculo->estado = $data['estado'];
        $vehiculo->save();

        return $vehiculo;
    }

    function update(int $id, array $data): Vehiculo
    {
        $vehiculo = Vehiculo::find($id);
        if (empty($vehiculo)) {
            throw new Exception("Vehículo no encontrado", 404);
        }

        // Se combinan los datos actuales con los nuevos (permite editar solo algunos campos)
        $data = array_merge($vehiculo->toArray(), $data);

        $this->validar($data);
        $data['placa'] = strtoupper($data['placa']);
        $this->validar_placa_unica($data['placa'], $id);

        $vehiculo->fill($this->solo_campos($data));
        $vehiculo->estado = $data['estado'];
        $vehiculo->save();

        return $vehiculo;
    }

    function cambiar_estado(int $id, string $estado): Vehiculo
    {
        $vehiculo = Vehiculo::find($id);
        if (empty($vehiculo)) {
            throw new Exception("Vehículo no encontrado", 404);
        }

        if (!in_array($estado, self::ESTADOS)) {
            throw new Exception("Estado inválido. Valores permitidos: " . implode(', ', self::ESTADOS), 400);
        }

        $vehiculo->estado = $estado;
        $vehiculo->save();

        return $vehiculo;
    }

    // ---------------- Validaciones ----------------

    private function validar(array $data): void
    {
        foreach (self::CAMPOS as $campo) {
            if (!isset($data[$campo]) || trim((string) $data[$campo]) === '') {
                throw new Exception("El campo $campo es obligatorio", 400);
            }
        }

        if (!is_numeric($data['capacidad_carga']) || (float) $data['capacidad_carga'] <= 0) {
            throw new Exception("La capacidad de carga debe ser un número mayor a 0", 400);
        }

        if (!in_array($data['estado'], self::ESTADOS)) {
            throw new Exception("Estado inválido. Valores permitidos: " . implode(', ', self::ESTADOS), 400);
        }
    }

    private function validar_placa_unica(string $placa, ?int $excluir_id = null): void
    {
        $query = Vehiculo::where('placa', $placa);
        if ($excluir_id !== null) {
            $query->where('id', '!=', $excluir_id);
        }

        if ($query->exists()) {
            throw new Exception("Ya existe un vehículo con la placa $placa", 409);
        }
    }

    private function solo_campos(array $data): array
    {
        return array_intersect_key($data, array_flip(self::CAMPOS));
    }
}