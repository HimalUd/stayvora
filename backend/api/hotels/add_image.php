<?php
require_once __DIR__ . '/../../utils/cors.php';
applyCors();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["message" => "Method not allowed"]);
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../utils/auth_middleware.php';

requireOwner();

$db = new Database();
$conn = $db->getConnection();

$hotelId = 0;
$imageUrl = '';

if (!empty($_FILES['image']['tmp_name'])) {
    $hotelId = (int)($_POST['hotel_id'] ?? 0);
    if (!$hotelId) {
        jsonResponse(["message" => "Hotel ID is required"], 400);
    }

    $stmt = $conn->prepare("SELECT id, owner_id FROM hotels WHERE id = ?");
    $stmt->execute([$hotelId]);
    $hotel = $stmt->fetch();

    if (!$hotel) {
        jsonResponse(["message" => "Hotel not found"], 404);
    }
    if ((int)$hotel['owner_id'] !== (int)$_SESSION['user_id']) {
        jsonResponse(["message" => "You can only add images to your own hotels"], 403);
    }

    $file = $_FILES['image'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        jsonResponse(["message" => "Upload failed. Please try again"], 400);
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        jsonResponse(["message" => "Image must be 5MB or smaller"], 422);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $mimeExt = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
    if (!isset($mimeExt[$mime])) {
        jsonResponse(["message" => "Only JPG, PNG, GIF, and WEBP images are allowed"], 422);
    }

    $uploadDir = __DIR__ . '/../../uploads/hotels/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = uniqid('hotel_', true) . '.' . $mimeExt[$mime];
    $dest = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        jsonResponse(["message" => "Failed to upload image"], 500);
    }

    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
    $imageUrl = $scriptDir . '/uploads/hotels/' . $filename;
} else {
    $input = getInput();
    $hotelId = (int)($input['hotel_id'] ?? 0);
    $imageUrl = trim($input['image_url'] ?? '');

    if (!$hotelId) {
        jsonResponse(["message" => "Hotel ID is required"], 400);
    }
    if (empty($imageUrl)) {
        jsonResponse(["message" => "Image URL is required"], 422);
    }
    if (!preg_match('/^https?:\/\//i', $imageUrl)) {
        jsonResponse(["message" => "Image URL must start with http:// or https://"], 422);
    }

    $stmt = $conn->prepare("SELECT id, owner_id FROM hotels WHERE id = ?");
    $stmt->execute([$hotelId]);
    $hotel = $stmt->fetch();

    if (!$hotel) {
        jsonResponse(["message" => "Hotel not found"], 404);
    }
    if ((int)$hotel['owner_id'] !== (int)$_SESSION['user_id']) {
        jsonResponse(["message" => "You can only add images to your own hotels"], 403);
    }
}

$stmt = $conn->prepare("INSERT INTO hotel_images (hotel_id, image_url) VALUES (?, ?)");
$stmt->execute([$hotelId, $imageUrl]);

jsonResponse(["message" => "Image added successfully", "id" => (int)$conn->lastInsertId()], 201);
