<?php
// services/finance/public/index.php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../../../shared/Database/Connection.php';
require_once __DIR__ . '/../../../shared/Http/Response.php';
require_once __DIR__ . '/../../../shared/Http/Request.php';
require_once __DIR__ . '/../../../shared/Helpers/Validator.php';
require_once __DIR__ . '/../../../shared/Events/EventBus.php';
require_once __DIR__ . '/../src/Controllers/InvoiceController.php';

use CampRent\Shared\Http\Request;
use CampRent\Shared\Http\Response;

$request = new Request();
$path    = $request->path();
$method  = $request->method();

$routes = [
    'GET  /api/v1/invoices'              => [InvoiceController::class, 'index'],
    'GET  /api/v1/invoices/{id}'         => [InvoiceController::class, 'show'],
    'POST /api/v1/transactions'          => [InvoiceController::class, 'recordPayment'],
    'GET  /api/v1/finance/revenue'       => [InvoiceController::class, 'revenue'],
    'GET  /api/v1/finance/deposits'      => [InvoiceController::class, 'listDeposits'],
];

$matched = false;
foreach ($routes as $pattern => $handler) {
    [$patternMethod, $patternPath] = explode(' ', preg_replace('/\s+/', ' ', trim($pattern)), 2);
    if ($method !== $patternMethod) continue;

    $regex = '#^' . preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $patternPath) . '$#';
    if (preg_match($regex, $path, $matches)) {
        [$controllerClass, $action] = $handler;
        (new $controllerClass())->$action($request, $matches);
        $matched = true;
        break;
    }
}

if (!$matched) {
    Response::error('Endpoint tidak ditemukan', 404);
}
