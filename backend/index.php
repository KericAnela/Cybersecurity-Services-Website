<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/middleware/RequestLogMiddleware.php';
require_once __DIR__ . '/middleware/ErrorMiddleware.php';
require_once __DIR__ . '/middleware/RoleMiddleware.php';
require_once __DIR__ . '/utils/Roles.php';

$request_logger = new RequestLogMiddleware();
Flight::before('start', function () use ($request_logger) {
    $request_logger->before();
});
$error_handler = new ErrorMiddleware();
Flight::map('error', [$error_handler, 'handle']);
Flight::map('notFound', [$error_handler, 'not_found']);

require_once __DIR__ . '/rest/services/ConsultationService.php';
require_once __DIR__ . '/rest/services/DocumentService.php';
require_once __DIR__ . '/rest/services/ServiceService.php';
require_once __DIR__ . '/rest/services/UpdateService.php';
require_once __DIR__ . '/rest/services/UserService.php';
require_once __DIR__ . '/rest/services/NvdService.php';
require_once __DIR__ . '/rest/services/AuthService.php';

Flight::register('consultation_service', 'ConsultationService');
Flight::register('document_service', 'DocumentService');
Flight::register('service_service', 'ServiceService');
Flight::register('update_service', 'UpdateService');
Flight::register('user_service', 'UserService');
Flight::register('nvd_service', 'NvdService');
Flight::register('auth_service', 'AuthService');

Flight::route('GET /', function () {
    Flight::json(['app' => 'CyberGuard', 'message' => 'The backend is running.']);
});

require_once __DIR__ . '/rest/routes/ConsultationRoutes.php';
require_once __DIR__ . '/rest/routes/DocumentRoutes.php';
require_once __DIR__ . '/rest/routes/ServiceRoutes.php';
require_once __DIR__ . '/rest/routes/UpdateRoutes.php';
require_once __DIR__ . '/rest/routes/UserRoutes.php';
require_once __DIR__ . '/rest/routes/NvdRoutes.php';
require_once __DIR__ . '/rest/routes/AuthRoutes.php';

// protected routes – AuthMiddleware runs before EVERY route in this group
Flight::group('', function () {
    require_once __DIR__ . '/rest/routes/ConsultationRoutes.php';
    require_once __DIR__ . '/rest/routes/DocumentRoutes.php';
    require_once __DIR__ . '/rest/routes/ServiceRoutes.php';
    require_once __DIR__ . '/rest/routes/UpdateRoutes.php';
    require_once __DIR__ . '/rest/routes/UserRoutes.php';
    require_once __DIR__ . '/rest/routes/NvdRoutes.php';
}, [new AuthMiddleware()]);

Flight::start();