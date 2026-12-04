<?php

use App\Presentation\Middleware\AuthMiddleware;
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
};