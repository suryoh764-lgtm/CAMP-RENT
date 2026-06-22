<?php
// services/booking/public/index.php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../../../shared/Database/Connection.php';
require_once __DIR__ . '/../../../shared/Http/Response.php';
require_once __DIR__ . '/../../../shared/Http/Request.php';
require_once __DIR__ . '/../../../shared/Helpers/Validator.php';
require_once __DIR__ . '/../../../shared/Events/EventBus.php';
require_once __DIR__ . '/../src/Controllers/BookingController.php';

use CampRent\Shared\Http\Request;
use CampRent\Shared\Http\Response;

$request = new Request();
$path    = $request->path();
$method  = $request->method();

$routes = [
    'GET  /api/v1/bookings'                    => [BookingController::class, 'index'],
    'GET  /api/v1/bookings/{id}'               => [BookingController::class, 'show'],
    'POST /api/v1/bookings'                    => [BookingController::class, 'store'],
    'POST /api/v1/bookings/{id}/verify'        => [BookingController::class, 'verify'],
    'POST /api/v1/bookings/{id}/confirm-payment'=> [BookingController::class, 'confirmPayment'],
    'POST /api/v1/bookings/{id}/checkout'      => [BookingController::class, 'checkout'],
    'POST /api/v1/bookings/{id}/checkin'       => [BookingController::class, 'checkin'],
    'POST /api/v1/bookings/{id}/cancel'        => [BookingController::class, 'cancel'],
    'GET  /api/v1/bookings/stats'              => [BookingController::class, 'stats'],
    'GET  /api/v1/bookings/active'             => [BookingController::class, 'activeBookings'],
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
    Response::error('Endpoint tidak ditemukan: ' . $method . ' ' . $path, 404);
}
