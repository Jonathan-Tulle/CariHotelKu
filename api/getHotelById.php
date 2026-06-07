<?php
require_once '../config.php';
header('Content-Type: application/json');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    jsonResponse(['message' => 'ID tidak valid'], 400);
}

$stmt = $conn->prepare("SELECT * FROM hotels WHERE id = ? AND deleted_at IS NULL");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$hotel = $result->fetch_assoc();

if ($hotel) {
    jsonResponse($hotel);
} else {
    http_response_code(404);
    jsonResponse(['message' => 'Hotel tidak ditemukan'], 404);
}
?>