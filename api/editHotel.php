<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    jsonResponse(['message' => 'Forbidden'], 403);
}

$data        = json_decode(file_get_contents('php://input'), true);
$id          = $data['id']          ?? 0;
$name        = $data['name']        ?? '';
$location    = $data['location']    ?? '';
$price       = $data['price']       ?? 0;
$rating      = $data['rating']      ?? 4.0;
$icon        = $data['icon']        ?? '🏨';
$image_path  = trim($data['image_path']  ?? '');   // ← BARU
$description = $data['description'] ?? '';
$amenities   = json_encode($data['amenities'] ?? []);

if (!$id || !$name || !$location || !$price) {
    http_response_code(400);
    jsonResponse(['message' => 'Data tidak lengkap'], 400);
}

// ssidssssi → name,location,price,rating,icon,image_path,description,amenities,id
$stmt = $conn->prepare(
    "UPDATE hotels 
     SET name=?, location=?, price=?, rating=?, icon=?, image_path=?, description=?, amenities=?
     WHERE id=? AND deleted_at IS NULL"
);
$stmt->bind_param("ssidssssi",
    $name, $location, $price, $rating, $icon,
    $image_path, $description, $amenities, $id
);

if ($stmt->execute()) {
    jsonResponse(['message' => 'Hotel berhasil diupdate']);
} else {
    http_response_code(500);
    jsonResponse(['message' => 'Gagal mengupdate hotel'], 500);
}
?>