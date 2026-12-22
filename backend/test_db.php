<?php
require_once __DIR__ . '/utils/cors.php';
applyCors();

if (!headers_sent()) {
    header('Content-Type: application/json; charset=UTF-8');
}

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
if (!$isLocal && !$isAdmin) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Forbidden"]);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    $dbName = $conn->query("SELECT DATABASE()")->fetchColumn();
    echo json_encode([
        "status" => "success",
        "message" => "Backend connected to database",
        "database" => $dbName,
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Failed to connect to database"
    ], JSON_PRETTY_PRINT);
}
