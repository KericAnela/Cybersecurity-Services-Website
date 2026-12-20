<?php
/**
 * PRESENTATION LAYER – authentication
 * register and login are PUBLIC; /auth/me needs a valid token (route-level middleware).
 */

Flight::route('POST /auth/register', function () {
    try {
        $data = Flight::request()->data->getData();
        if (!is_array($data) || empty($data)) {
            $decoded = json_decode((string) Flight::request()->getBody(), true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        $result = Flight::auth_service()->register($data);
        Flight::json($result, 201);
    } catch (\Throwable $e) {
        error_log($e->getMessage() . "\n" . $e->getTraceAsString());
        Flight::json([
            'error' => $e->getMessage(),
            'line' => $e->getLine(),
        ], 500);
    }
});

Flight::route('POST /auth/login', function () {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::auth_service()->login($data));
});

Flight::route('GET /auth/me', function () {
    Flight::json(Flight::auth_service()->get_profile(Flight::get('user')['id']));
})->addMiddleware(new AuthMiddleware());

Flight::route('PUT /auth/me', function () {
    $data = Flight::request()->data->getData();
    Flight::json(Flight::auth_service()->update_profile(Flight::get('user')['id'], $data));
})->addMiddleware(new AuthMiddleware());
