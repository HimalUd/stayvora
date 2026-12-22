<?php
require_once __DIR__ . '/../config/session.php';

function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function getInput() {
    $input = json_decode(file_get_contents('php://input'), true);
    return is_array($input) ? $input : [];
}

function requireActiveUser(PDO $conn): void {
    $stmt = $conn->prepare("SELECT id, role, is_active FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || (isset($user['is_active']) && !(int)$user['is_active'])) {
        destroySession();
        jsonResponse(["message" => "Unauthorized. Please login again."], 401);
    }
}
