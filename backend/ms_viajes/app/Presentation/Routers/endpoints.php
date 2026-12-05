<?php

use App\Presentation\Middleware\AuthMiddleware;
use App\Presentation\Repositories\ViajesRepository;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    $app->group('/viajes', function (RouteCollectorProxy $group) {
        $group->get('/{id:[0-9]+}/seguimientos', [ViajesRepository::class, 'seguimientos']);
        $group->post('/{id:[0-9]+}/iniciar', [ViajesRepository::class, 'iniciar']);
        $group->post('/{id:[0-9]+}/novedad', [ViajesRepository::class, 'novedad']);
        $group->post('/{id:[0-9]+}/finalizar', [ViajesRepository::class, 'finalizar']);
    })->add(new AuthMiddleware());
};