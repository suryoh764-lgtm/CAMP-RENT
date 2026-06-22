<?php
// services/auth/public/index.php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../../../shared/Database/Connection.php';
require_once __DIR__ . '/../../../shared/Http/Response.php';
require_once __DIR__ . '/../../../shared/Http/Request.php';
require_once __DIR__ . '/../../../shared/Helpers/Validator.php';
require_once __DIR__ . '/../src/Controllers/AuthController.php';

use CampRent\Shared\Http\Request;
use CampRent\Shared\Http\Response;

$request = new Request();
$path    = $request->path();
$method  = $request->method();

// Simple router
$routes = [
    'POST /api/v1/auth/login'       => [AuthController::class, 'login'],
    'POST /api/v1/auth/register'    => [AuthController::class, 'register'],
    'POST /api/v1/auth/refresh'     => [AuthController::class, 'refresh'],
    'POST /api/v1/auth/logout'      => [AuthController::class, 'logout'],
    'GET  /api/v1/auth/me'          => [AuthController::class, 'me'],
    'PUT  /api/v1/auth/profile'     => [AuthController::class, 'updateProfile'],
    'POST /api/v1/auth/upload-ktp'  => [AuthController::class, 'uploadKtp'],
    'GET  /api/v1/auth/users'       => [AuthController::class, 'listUsers'],
];

$matchedRoute = "{$method} {$path}";

if (isset($routes[$matchedRoute])) {
    [$controllerClass, $action] = $routes[$matchedRoute];
    $controller = new $controllerClass();
    $controller->$action($request);
} else {
    Response::error('Endpoint tidak ditemukan: ' . $matchedRoute, 404);
}
