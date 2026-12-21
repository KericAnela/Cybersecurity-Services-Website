<?php
require_once __DIR__ . '/../services/UserService.php';

$userService = new UserService();

function sendUserRouteError(Throwable $e) {
    $status = ($e instanceof NotFoundException) ? 404 : 400;
    Flight::json(['error' => $e->getMessage()], $status);
}

Flight::route('GET /users', function() use ($userService) {
    try {
        Flight::json(['data' => $userService->get_all()]);
    } catch (Throwable $e) {
        sendUserRouteError($e);
    }
});

Flight::route('GET /users/@id', function($id) use ($userService) {
    try {
        Flight::json(['data' => $userService->get_by_id($id)]);
    } catch (Throwable $e) {
        sendUserRouteError($e);
    }
});

Flight::route('POST /users', function() use ($userService) {
    $data = Flight::request()->data->getData();
    try {
        $result = $userService->create($data);
        Flight::json(['message' => 'User created successfully', 'data' => $result], 201);
    } catch (Throwable $e) {
        sendUserRouteError($e);
    }
});

Flight::route('PUT /users/@id', function($id) use ($userService) {
    $data = Flight::request()->data->getData();
    try {
        $result = $userService->update($id, $data);
        Flight::json(['message' => 'User updated successfully', 'data' => $result]);
    } catch (Throwable $e) {
        sendUserRouteError($e);
    }
});

Flight::route('DELETE /users/@id', function($id) use ($userService) {
    try {
        $userService->delete($id);
        Flight::json(['message' => 'User deleted successfully']);
    } catch (Throwable $e) {
        sendUserRouteError($e);
    }
});