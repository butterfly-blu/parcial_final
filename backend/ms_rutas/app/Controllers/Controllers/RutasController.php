<?php

namespace App\Controllers;

use App\Models\Ruta;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class RutasController
{
    const OBLIGATORIOS = ['ciudad_origen', 'ciudad_destino', 'distancia', 'tiempo_estimado'];

    const CAMPOS = ['ciudad_origen', 'ciudad_destino', 'distancia', 'tiempo_estimado', 'observaciones'];

    // Listar con filtros opcionales: origen, destino
    function all(array $filtros): Collection
    {
        $query = Ruta::query();

        if (!empty($filtros['origen'])) {
            $query->where('ciudad_origen', 'like', '%' . $filtros['origen'] . '%');
        }

        if (!empty($filtros['destino'])) {
            $query->where('ciudad_destino', 'like', '%' . $filtros['destino'] . '%');
        }

        return $query->orderBy('ciudad_origen')->get();
    }

    function find_by_id(int $id): Ruta|null
    {
        return Ruta::find($id);
    }

    function create(array $data): Ruta
    {
        $this->validar($data);
        $this->validar_duplicada($data);

        $ruta = new Ruta();
        $ruta->fill($this->solo_campos($data));
        $ruta->save();

        return $ruta;
    }

    function update(int $id, array $data): Ruta
    {
        $ruta = Ruta::find($id);
        if (empty($ruta)) {
            throw new Exception("Ruta no encontrada", 404);
        }

        // Se combinan los datos actuales con los nuevos (permite editar solo algunos campos)
        $data = array_merge($ruta->toArray(), $data);

        $this->validar($data);
        $this->validar_duplicada($data, $id);

        $ruta->fill($this->solo_campos($data));
        $ruta->save();

        return $ruta;
    }

    // ---------------- Validaciones ----------------

    private function validar(array $data): void
    {
        foreach (self::OBLIGATORIOS as $campo) {
            if (!isset($data[$campo]) || trim((string) $data[$campo]) === '') {
                throw new Exception("El campo $campo es obligatorio", 400);
            }
        }

        if (mb_strtolower($data['ciudad_origen']) === mb_strtolower($data['ciudad_destino'])) {
            throw new Exception("La ciudad de origen y la de destino no pueden ser iguales", 400);
        }

        if (!is_numeric($data['distancia']) || (float) $data['distancia'] <= 0) {
            throw new Exception("La distancia debe ser un número mayor a 0", 400);
        }
    }

    // No se permiten dos rutas con el mismo origen y destino
    private function validar_duplicada(array $data, ?int $excluir_id = null): void
    {
        $query = Ruta::where('ciudad_origen', $data['ciudad_origen'])
            ->where('ciudad_destino', $data['ciudad_destino']);

        if ($excluir_id !== null) {
            $query->where('id', '!=', $excluir_id);
        }

        if ($query->exists()) {
            throw new Exception(
                "Ya existe una ruta de " . $data['ciudad_origen'] . " a " . $data['ciudad_destino'],
                409
            );
        }
    }

    private function solo_campos(array $data): array
    {
        $campos = array_intersect_key($data, array_flip(self::CAMPOS));
        // Observaciones vacías se guardan como NULL
        if (isset($campos['observaciones']) && $campos['observaciones'] === '') {
            $campos['observaciones'] = null;
        }
        return $campos;
    }
}
