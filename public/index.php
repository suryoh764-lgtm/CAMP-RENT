<?php
// public/index.php

require_once __DIR__ . '/../autoloader.php';

use CampRent\Shared\Http\Request;
use CampRent\Shared\Http\Response;

// Enable CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Request-ID');
    exit;
}

$request = new Request();
$path    = $request->path();
$method  = $request->method();

$path = urldecode($path);

// Add missing path info if needed when running in XAMPP
if (strpos($path, '/website bo/public/index.php') !== false) {
    $path = str_replace('/website bo/public/index.php', '', $path);
    if ($path === '') $path = '/';
}

$routes = [
    // Auth Routes
    'POST /api/v1/auth/login'       => ['AuthController', 'login'],
    'POST /api/v1/auth/register'    => ['AuthController', 'register'],
    'POST /api/v1/auth/refresh'     => ['AuthController', 'refresh'],
    'POST /api/v1/auth/logout'      => ['AuthController', 'logout'],
    'GET  /api/v1/auth/me'          => ['AuthController', 'me'],
    'PUT  /api/v1/auth/profile'     => ['AuthController', 'updateProfile'],
    'POST /api/v1/auth/upload-ktp'  => ['AuthController', 'uploadKtp'],
    'GET  /api/v1/auth/users'       => ['AuthController', 'listUsers'],

    // Booking Routes
    'GET  /api/v1/bookings'                    => ['BookingController', 'index'],
    'GET  /api/v1/bookings/{id}'               => ['BookingController', 'show'],
    'POST /api/v1/bookings'                    => ['BookingController', 'store'],
    'POST /api/v1/bookings/{id}/verify'        => ['BookingController', 'verify'],
    'POST /api/v1/bookings/{id}/confirm-payment'=> ['BookingController', 'confirmPayment'],
    'POST /api/v1/bookings/{id}/checkout'      => ['BookingController', 'checkout'],
    'POST /api/v1/bookings/{id}/checkin'       => ['BookingController', 'checkin'],
    'POST /api/v1/bookings/{id}/cancel'        => ['BookingController', 'cancel'],
    'GET  /api/v1/bookings/stats'              => ['BookingController', 'stats'],
    'GET  /api/v1/bookings/active'             => ['BookingController', 'activeBookings'],

    // Equipment Routes
    'GET    /api/v1/equipment'              => ['EquipmentController', 'index'],
    'GET    /api/v1/equipment/{id}'         => ['EquipmentController', 'show'],
    'POST   /api/v1/equipment'              => ['EquipmentController', 'store'],
    'PUT    /api/v1/equipment/{id}'         => ['EquipmentController', 'update'],
    'DELETE /api/v1/equipment/{id}'         => ['EquipmentController', 'destroy'],
    'GET    /api/v1/equipment/{id}/calendar'=> ['EquipmentController', 'calendar'],
    'GET    /api/v1/equipment/{id}/reviews' => ['EquipmentController', 'reviews'],
    'POST   /api/v1/equipment/{id}/reviews' => ['EquipmentController', 'addReview'],
    'GET    /api/v1/equipment/top'          => ['EquipmentController', 'topRented'],
    'GET    /api/v1/categories'             => ['CategoryController', 'index'],
    'POST   /api/v1/categories'             => ['CategoryController', 'store'],
    'GET    /api/v1/equipment/check-stock'  => ['EquipmentController', 'checkStock'],

    // Finance Routes
    'GET  /api/v1/invoices'              => ['InvoiceController', 'index'],
    'GET  /api/v1/invoices/{id}'         => ['InvoiceController', 'show'],
    'POST /api/v1/transactions'          => ['InvoiceController', 'recordPayment'],
    'GET  /api/v1/finance/revenue'       => ['InvoiceController', 'revenue'],
    'GET  /api/v1/finance/deposits'      => ['InvoiceController', 'listDeposits'],

    // Notification Routes
    'GET  /api/v1/notifications'      => ['NotificationController', 'index'],
    'POST /api/v1/notifications/send' => ['NotificationController', 'send'],
    
    // Warehouse Routes
    'GET  /api/v1/warehouse/logs'     => ['WarehouseController', 'index'],
];

$matched = false;
foreach ($routes as $pattern => $handler) {
    [$patternMethod, $patternPath] = explode(' ', preg_replace('/\s+/', ' ', trim($pattern)), 2);
    if ($method !== $patternMethod) continue;

    $regex = '#^' . preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $patternPath) . '$#';
    if (preg_match($regex, $path, $matches)) {
        [$controllerClass, $action] = $handler;
        
        // Ensure class exists via autoloader
        if (class_exists($controllerClass)) {
            $controller = new $controllerClass();
            if (method_exists($controller, $action)) {
                $controller->$action($request, $matches);
                $matched = true;
                break;
            }
        }
    }
}

if (!$matched) {
    Response::error('Endpoint tidak ditemukan', 404);
}
