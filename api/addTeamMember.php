<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    jsonResponse(['message' => 'Forbidden'], 403);
}

$data = json_decode(file_get_contents('php://input'), true);
$name = $data['name'] ?? '';
$nim = $data['nim'] ?? '';
$role = $data['role'] ?? '';
$icon = $data['icon'] ?? '👤';
$email = $data['email'] ?? '';

if (!$name || !$nim || !$email) {
    http_response_code(400);
    jsonResponse(['message' => 'Data tidak lengkap'], 400);
}

$stmt = $conn->prepare("INSERT INTO team_members (name, nim, role, icon, email) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $name, $nim, $role, $icon, $email);
if ($stmt->execute()) {
    jsonResponse(['message' => 'Anggota berhasil ditambahkan', 'id' => $stmt->insert_id]);
} else {
    http_response_code(500);
    jsonResponse(['message' => 'Gagal menambahkan anggota'], 500);
}
?>