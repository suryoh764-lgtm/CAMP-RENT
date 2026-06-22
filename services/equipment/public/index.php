<?php
// services/equipment/public/index.php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../../../shared/Database/Connection.php';
require_once __DIR__ . '/../../../shared/Http/Response.php';
require_once __DIR__ . '/../../../shared/Http/Request.php';
require_once __DIR__ . '/../../../shared/Helpers/Validator.php';
require_once __DIR__ . '/../src/Controllers/EquipmentController.php';
require_once __DIR__ . '/../src/Controllers/CategoryController.php';

use CampRent\Shared\Http\Request;
use CampRent\Shared\Http\Response;

$request = new Request();
$path    = $request->path();
$method  = $request->method();

$routes = [
    'GET    /api/v1/equipment'              => [EquipmentController::class, 'index'],
    'GET    /api/v1/equipment/{id}'         => [EquipmentController::class, 'show'],
    'POST   /api/v1/equipment'              => [EquipmentController::class, 'store'],
    'PUT    /api/v1/equipment/{id}'         => [EquipmentController::class, 'update'],
    'DELETE /api/v1/equipment/{id}'         => [EquipmentController::class, 'destroy'],
    'GET    /api/v1/equipment/{id}/calendar'=> [EquipmentController::class, 'calendar'],
    'GET    /api/v1/equipment/{id}/reviews' => [EquipmentController::class, 'reviews'],
    'POST   /api/v1/equipment/{id}/reviews' => [EquipmentController::class, 'addReview'],
    'GET    /api/v1/equipment/top'          => [EquipmentController::class, 'topRented'],
    'GET    /api/v1/categories'             => [CategoryController::class, 'index'],
    'POST   /api/v1/categories'             => [CategoryController::class, 'store'],
    'GET    /api/v1/equipment/check-stock'  => [EquipmentController::class, 'checkStock'],
];

// Simple pattern matching
$matched = false;
foreach ($routes as $pattern => $handler) {
    [$patternMethod, $patternPath] = explode(' ', preg_replace('/\s+/', ' ', trim($pattern)), 2);

    if ($method !== $patternMethod) continue;

    // Convert {id} to regex
    $regex = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $patternPath);
    $regex = '#^' . $regex . '$#';

    if (preg_match($regex, $path, $matches)) {
        [$controllerClass, $action] = $handler;
        $controller = new $controllerClass();
        $controller->$action($request, $matches);
        $matched = true;
        break;
    }
}

if (!$matched) {
    Response::error('Endpoint tidak ditemukan: ' . $method . ' ' . $path, 404);
}
