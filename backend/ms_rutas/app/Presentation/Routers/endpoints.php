<?php

use App\Presentation\Middleware\AuthMiddleware;
use App\Presentation\Repositories\ProgramacionesRepository;
use App\Presentation\Repositories\RutasRepository;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    $app->group('/rutas', function (RouteCollectorProxy $group) {
        $group->get('', [RutasRepository::class, 'get_all']);
        $group->get('/{id:[0-9]+}', [RutasRepository::class, 'get_one']);
        $group->post('', [RutasRepository::class, 'create']);
        $group->put('/{id:[0-9]+}', [RutasRepository::class, 'update']);
    })->add(new AuthMiddleware());

    $app->group('/programaciones', function (RouteCollectorProxy $group) {
        $group->get('', [ProgramacionesRepository::class, 'get_all']);
        $group->get('/{id:[0-9]+}', [ProgramacionesRepository::class, 'get_one']);
        $group->post('', [ProgramacionesRepository::class, 'create']);
        $group->put('/{id:[0-9]+}', [ProgramacionesRepository::class, 'update']);
        $group->patch('/{id:[0-9]+}/cancelar', [ProgramacionesRepository::class, 'cancelar']);
    })->add(new AuthMiddleware());
};