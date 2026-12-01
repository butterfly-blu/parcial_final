<?php

namespace App\Controllers;

use App\Models\Conductor;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class ConductoresController
{
    const ESTADOS = ['disponible', 'en_ruta', 'inactivo'];

    const CAMPOS = [
        'nombres', 'apellidos', 'documento', 'telefono', 'correo',
        'numero_licencia', 'categoria_licencia', 'fecha_vencimiento_licencia',
    ];

    // Listar con filtros opcionales: documento, licencia, estado
    function all(array $filtros): Collection
    {
        $query = Conductor::query();

        if (!empty($filtros['documento'])) {
            $query->where('documento', 'like', '%' . $filtros['documento'] . '%');
        }

        if (!empty($filtros['licencia'])) {
            $query->where('numero_licencia', 'like', '%' . $filtros['licencia'] . '%');
        }

        if (!empty($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }

        return $query->orderBy('apellidos')->get();
    }

    function find_by_id(int $id): Conductor|null
    {
        return Conductor::find($id);
    }

    function create(array $data): Conductor
    {
        $data['estado'] = $data['estado'] ?? 'disponible';

        $this->validar($data);
        $this->validar_duplicados($data);

        $conductor = new Conductor();
        $conductor->fill($this->solo_campos($data));
        $conductor->estado = $data['estado'];
        $conductor->save();

        return $conductor;
    }

    function update(int $id, array $data): Conductor
    {
        $conductor = Conductor::find($id);
        if (empty($conductor)) {
            throw new Exception("Conductor no encontrado", 404);
        }

        // Se combinan los datos actuales con los nuevos (permite editar solo algunos campos)
        $data = array_merge($conductor->toArray(), $data);

        $this->validar($data);
        $this->validar_duplicados($data, $id);

        $conductor->fill($this->solo_campos($data));
        $conductor->estado = $data['estado'];
        $conductor->save();

        return $conductor;
    }

    function cambiar_estado(int $id, string $estado): Conductor
    {
        $conductor = Conductor::find($id);
        if (empty($conductor)) {
            throw new Exception("Conductor no encontrado", 404);
        }

        if (!in_array($estado, self::ESTADOS)) {
            throw new Exception("Estado inválido. Valores permitidos: " . implode(', ', self::ESTADOS), 400);
        }

        $conductor->estado = $estado;
        $conductor->save();

        return $conductor;
    }

    // ---------------- Validaciones ----------------

    private function validar(array $data): void
    {
        foreach (self::CAMPOS as $campo) {
            if (!isset($data[$campo]) || trim((string) $data[$campo]) === '') {
                throw new Exception("El campo $campo es obligatorio", 400);
            }
        }

        if (!filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("El correo electrónico no es válido", 400);
        }

        if (!in_array($data['estado'], self::ESTADOS)) {
            throw new Exception("Estado inválido. Valores permitidos: " . implode(', ', self::ESTADOS), 400);
        }

        // Fecha de vencimiento: formato válido y posterior a hoy
        $fecha = \DateTime::createFromFormat('Y-m-d', $data['fecha_vencimiento_licencia']);
        if (!$fecha || $fecha->format('Y-m-d') !== $data['fecha_vencimiento_licencia']) {
            throw new Exception("La fecha de vencimiento debe tener el formato AAAA-MM-DD", 400);
        }

        if ($data['fecha_vencimiento_licencia'] <= date('Y-m-d')) {
            throw new Exception("La licencia está vencida: la fecha de vencimiento debe ser posterior a hoy", 400);
        }
    }

    private function validar_duplicados(array $data, ?int $excluir_id = null): void
    {
        $existe = function (string $campo, string $valor) use ($excluir_id) {
            $query = Conductor::where($campo, $valor);
            if ($excluir_id !== null) {
                $query->where('id', '!=', $excluir_id);
            }
            return $query->exists();
        };

        if ($existe('documento', $data['documento'])) {
            throw new Exception("Ya existe un conductor con el documento " . $data['documento'], 409);
        }

        if ($existe('numero_licencia', $data['numero_licencia'])) {
            throw new Exception("Ya existe un conductor con la licencia " . $data['numero_licencia'], 409);
        }

        if ($existe('correo', $data['correo'])) {
            throw new Exception("Ya existe un conductor con el correo " . $data['correo'], 409);
        }
    }

    private function solo_campos(array $data): array
    {
        return array_intersect_key($data, array_flip(self::CAMPOS));
    }
}