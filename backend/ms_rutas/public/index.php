<?php

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/Base/database.php';
date_default_timezone_set('America/Bogota');

$app = AppFactory::create();

$rutas_endpoints = require __DIR__ . '/../app/Presentation/Routers/endpoints.php';

$cors = require __DIR__ . '/../app/Base/cors.php';

$cors($app);

$app->get('/', function (Request $request, Response $response, $args) {
    $response->getBody()->write("Microservicio ms-rutas  en ejecución");
    return $response;
});

$rutas_endpoints($app);

$app->run();