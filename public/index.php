<?php
declare(strict_types=1);

/**
 * Front controller — every request enters here: index.php?r=<route>
 */
require dirname(__DIR__) . '/app/bootstrap.php';

$routes = [
    'GET' => [
        'login'               => [AuthController::class, 'showLogin'],
        'register'            => [AuthController::class, 'showRegister'],
        'dashboard'           => [DashboardController::class, 'index'],
        'students'            => [StudentController::class, 'index'],
        'students/show'       => [StudentController::class, 'show'],
        'students/create'     => [StudentController::class, 'create'],
        'students/edit'       => [StudentController::class, 'edit'],
        'fees'                => [FeeController::class, 'index'],
        'fees/create'         => [FeeController::class, 'create'],
        'fees/edit'           => [FeeController::class, 'edit'],
        'payments'            => [PaymentController::class, 'index'],
        'payments/create'     => [PaymentController::class, 'create'],
        'payments/edit'       => [PaymentController::class, 'edit'],
        'payments/receipt'    => [PaymentController::class, 'receipt'],
        'users'               => [UserController::class, 'index'],
        'users/create'        => [UserController::class, 'create'],
        'users/edit'          => [UserController::class, 'edit'],
        'api/students/search' => [ApiController::class, 'searchStudents'],
        'api/students/fees'   => [ApiController::class, 'studentFees'],
        'api/stats'           => [ApiController::class, 'stats'],
    ],
    'POST' => [
        'login'            => [AuthController::class, 'login'],
        'register'         => [AuthController::class, 'register'],
        'logout'           => [AuthController::class, 'logout'],
        'students/store'   => [StudentController::class, 'store'],
        'students/update'  => [StudentController::class, 'update'],
        'students/delete'  => [StudentController::class, 'delete'],
        'fees/store'       => [FeeController::class, 'store'],
        'fees/update'      => [FeeController::class, 'update'],
        'fees/delete'      => [FeeController::class, 'delete'],
        'payments/store'   => [PaymentController::class, 'store'],
        'payments/update'  => [PaymentController::class, 'update'],
        'payments/delete'  => [PaymentController::class, 'delete'],
        'users/store'      => [UserController::class, 'store'],
        'users/update'     => [UserController::class, 'update'],
        'users/delete'     => [UserController::class, 'delete'],
    ],
];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$route  = is_string($_GET['r'] ?? null) ? trim($_GET['r'], '/') : '';
if ($route === '') {
    $route = Auth::check() ? 'dashboard' : 'login';
}
$isApi = str_starts_with($route, 'api/');

try {
    if (!isset($routes[$method][$route])) {
        $knownElsewhere = isset($routes['GET'][$route]) || isset($routes['POST'][$route]);
        http_response_code($knownElsewhere ? 405 : 404);
        if ($isApi) {
            json_response(['ok' => false, 'error' => 'Not found'], $knownElsewhere ? 405 : 404);
        }
        view('errors/404', ['title' => 'Not found', 'what' => 'Page']);
        exit;
    }

    // CSRF check for EVERY state-changing request
    if ($method === 'POST' && !Csrf::verify($_POST['csrf_token'] ?? null)) {
        http_response_code(403);   // standard code (Apache turns non-standard 419 into 500)
        view('errors/419', ['title' => 'Session expired']);
        exit;
    }

    [$class, $action] = $routes[$method][$route];
    (new $class())->$action();
} catch (PDOException $e) {
    error_log('[FeeTrack] ' . $e->getMessage());
    http_response_code(500);
    if ($isApi) {
        json_response(['ok' => false, 'error' => 'Database error'], 500);
    }
    view('errors/500', ['title' => 'Server error', 'detail' => config('app.debug') ? $e->getMessage() : null]);
} catch (Throwable $e) {
    error_log('[FeeTrack] ' . $e);
    http_response_code(500);
    if ($isApi) {
        json_response(['ok' => false, 'error' => 'Server error'], 500);
    }
    view('errors/500', ['title' => 'Server error', 'detail' => config('app.debug') ? $e->getMessage() : null]);
}
