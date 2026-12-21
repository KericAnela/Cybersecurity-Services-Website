<?php
require_once __DIR__ . '/../../utils/exceptions.php';

Flight::route('GET /nvd', function () {
    $request = Flight::request();
    $q = isset($request->query['q']) ? (string) $request->query['q'] : '';
    $severity = isset($request->query['severity']) ? (string) $request->query['severity'] : '';

    $apiKey = $_ENV['NVD_API_KEY'] ?? getenv('NVD_API_KEY') ?: null;

    try {
        $results = Flight::nvd_service()->search($q, $severity, $apiKey);
        Flight::json(['results' => $results]);
    } catch (HttpException $e) {
        Flight::halt($e->get_status(), json_encode(['error' => $e->getMessage()]));
    } catch (Throwable $e) {
        Flight::halt(500, json_encode(['error' => 'Unexpected server error.']));
    }
});