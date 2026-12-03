<?php

use App\Presentation\Middleware\AuthMiddleware;
use App\Presentation\Repositories\VehiculosRepository;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    $app->group('/vehiculos', function (RouteCollectorProxy $group) {
        $group->get('', [VehiculosRepository::class, 'get_all']);
        $group->get('/{id:[0-9]+}', [VehiculosRepository::class, 'get_one']);
        $group->post('', [VehiculosRepository::class, 'create']);
        $group->put('/{id:[0-9]+}', [VehiculosRepository::class, 'update']);
        $group->patch('/{id:[0-9]+}/estado', [VehiculosRepository::class, 'cambiar_estado']);
    })->add(new AuthMiddleware());
};