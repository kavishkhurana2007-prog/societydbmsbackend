
<?php

function setCORS() {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

    $configured = getenv('FRONTEND_ORIGIN');

    $allowedOrigins = $configured !== false
        ? array_map('trim', explode(',', $configured))
        : [
            'http://localhost',
            'http://127.0.0.1',
            'http://localhost:5500',
            'http://127.0.0.1:5500',
            'http://localhost:8000',
            'http://127.0.0.1:8000'
        ];

    if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
        header("Access-Control-Allow-Origin: $origin");
        header('Vary: Origin');
    }

    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
}

function sendResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getRequestData() {
    $input = file_get_contents('php://input');

    if ($input === '') {
        return [];
    }

    $data = json_decode($input, true);

    if (!is_array($data)) {
        sendResponse([
            'success' => false,
            'message' => 'Invalid JSON request body'
        ], 400);
    }

    return $data;
}
