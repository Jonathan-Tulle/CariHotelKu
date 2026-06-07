<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    jsonResponse(['message' => 'Forbidden'], 403);
}

$data = json_decode(file_get_contents('php://input'), true);
$name = $data['name'] ?? '';
$location = $data['location'] ?? '';
$price = $data['price'] ?? 0;

if (!$name || !$location || !$price) {
    http_response_code(400);
    jsonResponse(['message' => 'Data tidak lengkap'], 400);
}

$stmt = $conn->prepare("INSERT INTO hotels (name, location, price, icon, rating, description, amenities, deleted_at) VALUES (?, ?, ?, '🏨', 4.0, 'Hotel baru', '[\"WiFi\",\"Parkir\",\"AC\"]', NULL)");
$stmt->bind_param("ssi", $name, $location, $price);
if ($stmt->execute()) {
    jsonResponse(['message' => 'Hotel berhasil ditambahkan', 'id' => $stmt->insert_id]);
} else {
    http_response_code(500);
    jsonResponse(['message' => 'Gagal menambahkan hotel'], 500);
}
?>