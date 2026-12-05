<?php

namespace App\Presentation\Repositories;

use App\Controllers\ViajesController;
use Exception;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ViajesRepository
{
    function seguimientos(Request $req, Response $resp, $args): Response
    {
        try {
            $controller = new ViajesController();
            $rows = $controller->seguimientos((int) $args['id']);
        } catch (Exception $e) {
            return $this->error($resp, $e);
        }

        return $this->json($resp, $rows->toArray(), 200);
    }

    function iniciar(Request $req, Response $resp, $args): Response
    {
        $data = $this->body($req);

        try {
            $controller = new ViajesController();
            $row = $controller->iniciar((int) $args['id'], (string) ($data['novedad'] ?? ''));
        } catch (Exception $e) {
            return $this->error($resp, $e);
        }

        return $this->json($resp, ["message" => "Viaje iniciado correctamente", "data" => $row->toArray()], 200);
    }

    function novedad(Request $req, Response $resp, $args): Response
    {
        $data = $this->body($req);

        try {
            $controller = new ViajesController();
            $row = $controller->novedad(
                (int) $args['id'],
                (string) ($data['estado'] ?? ''),
                (string) ($data['novedad'] ?? '')
            );
        } catch (Exception $e) {
            return $this->error($resp, $e);
        }

        return $this->json($resp, ["message" => "Novedad registrada correctamente", "data" => $row->toArray()], 201);
    }

    function finalizar(Request $req, Response $resp, $args): Response
    {
        $data = $this->body($req);

        try {
            $controller = new ViajesController();
            $row = $controller->finalizar((int) $args['id'], (string) ($data['novedad'] ?? ''));
        } catch (Exception $e) {
            return $this->error($resp, $e);
        }

        return $this->json($resp, ["message" => "Viaje finalizado correctamente", "data" => $row->toArray()], 200);
    }

    //Utilidades 

    private function body(Request $req): array
    {
        $data = json_decode($req->getBody()->getContents(), true);
        if (!is_array($data)) {
            return [];
        }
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