<?php

use App\Presentation\Middleware\AuthMiddleware;
use App\Presentation\Repositories\ConductoresRepository;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    $app->group('/conductores', function (RouteCollectorProxy $group) {
        $group->get('', [ConductoresRepository::class, 'get_all']);
        $group->get('/{id:[0-9]+}', [ConductoresRepository::class, 'get_one']);
        $group->post('', [ConductoresRepository::class, 'create']);
        $group->put('/{id:[0-9]+}', [ConductoresRepository::class, 'update']);
        $group->patch('/{id:[0-9]+}/estado', [ConductoresRepository::class, 'cambiar_estado']);
    })->add(new AuthMiddleware());
};