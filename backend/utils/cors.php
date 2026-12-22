<?php
function applyCors(): void {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';

    $isLocalOrigin = (bool)preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#', $origin);
    $isSameHostOrigin = false;
    if ($origin && $host) {
        $originHost = parse_url($origin, PHP_URL_HOST);
        $isSameHostOrigin = $originHost && strcasecmp($originHost, $host) === 0;
    }

    if ($isLocalOrigin || $isSameHostOrigin) {
        header("Access-Control-Allow-Origin: $origin");
    } else {
        header('Access-Control-Allow-Origin: http://localhost:3000');
    }

    header('Vary: Origin');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Allow-Credentials: true');

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'OPTIONS') {
        http_response_code(200);
        exit;
    }

    // Basic CSRF mitigation for cookie-authenticated API: block cross-site unsafe requests.
    if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true) && $origin) {
        if (!$isLocalOrigin && !$isSameHostOrigin) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(["message" => "Forbidden origin"]);
            exit;
        }
    }
}
