<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    jsonResponse(['message' => 'Forbidden'], 403);
}

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;
$name = $data['name'] ?? '';
$nim = $data['nim'] ?? '';
$role = $data['role'] ?? '';
$icon = $data['icon'] ?? '';
$email = $data['email'] ?? '';

if (!$id || !$name || !$nim || !$email) {
    http_response_code(400);
    jsonResponse(['message' => 'Data tidak lengkap'], 400);
}

$stmt = $conn->prepare("UPDATE team_members SET name=?, nim=?, role=?, icon=?, email=? WHERE id=?");
$stmt->bind_param("sssssi", $name, $nim, $role, $icon, $email, $id);
if ($stmt->execute()) {
    jsonResponse(['message' => 'Anggota berhasil diupdate']);
} else {
    http_response_code(500);
    jsonResponse(['message' => 'Gagal mengupdate anggota'], 500);
}
?>