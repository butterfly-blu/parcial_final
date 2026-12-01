<?php

namespace App\Presentation\Repositories;

use App\Controllers\ConductoresController;
use Exception;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ConductoresRepository
{
    function get_all(Request $req, Response $resp, $args): Response
    {
        $controller = new ConductoresController();
        $rows = $controller->all($req->getQueryParams());

        return $this->json($resp, $rows->toArray(), 200);
    }

    function get_one(Request $req, Response $resp, $args): Response
    {
        $controller = new ConductoresController();
        $row = $controller->find_by_id((int) $args['id']);

        if (empty($row)) {
            return $this->json($resp, ["message" => "Conductor no encontrado"], 404);
        }

        return $this->json($resp, $row->toArray(), 200);
    }

    function create(Request $req, Response $resp, $args): Response
    {
        $data = $this->body($req);

        try {
            $controller = new ConductoresController();
            $row = $controller->create($data);
        } catch (Exception $e) {
            return $this->error($resp, $e);
        }

        return $this->json($resp, [
            "message" => "Conductor registrado correctamente",
            "data" => $row->toArray(),
        ], 201);
    }

    function update(Request $req, Response $resp, $args): Response
    {
        $data = $this->body($req);

        try {
            $controller = new ConductoresController();
            $row = $controller->update((int) $args['id'], $data);
        } catch (Exception $e) {
            return $this->error($resp, $e);
        }

        return $this->json($resp, [
            "message" => "Conductor actualizado correctamente",
            "data" => $row->toArray(),
        ], 200);
    }

    function cambiar_estado(Request $req, Response $resp, $args): Response
    {
        $data = $this->body($req);

        try {
            $controller = new ConductoresController();
            $row = $controller->cambiar_estado((int) $args['id'], (string) ($data['estado'] ?? ''));
        } catch (Exception $e) {
            return $this->error($resp, $e);
        }

        return $this->json($resp, [
            "message" => "Estado del conductor actualizado a " . $row->estado,
            "data" => $row->toArray(),
        ], 200);
    }

    // ---------------- Utilidades ----------------

    private function body(Request $req): array
    {
        $data = json_decode($req->getBody()->getContents(), true);
        if (!is_array($data)) {
            return [];
        }
        // Quitar espacios al inicio y final
        return array_map(fn($v) => is_string($v) ? trim($v) : $v, $data);
    }

    private function error(Response $resp, Exception $e): Response
    {
        $status = in_array($e->getCode(), [400, 404, 409]) ? $e->getCode() : 500;
        $message = $status === 500 ? "Error interno del servidor" : $e->getMessage();
        return $this->json($resp, ["message" => $message], $status);
    }

    private function json(Response $resp, array $data, int $status): Response
    {
        $resp->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $resp
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}