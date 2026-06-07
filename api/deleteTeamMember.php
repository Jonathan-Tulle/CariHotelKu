<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    jsonResponse(['message' => 'Forbidden'], 403);
}

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;

if (!$id) {
    http_response_code(400);
    jsonResponse(['message' => 'ID tidak valid'], 400);
}

$stmt = $conn->prepare("DELETE FROM team_members WHERE id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    jsonResponse(['message' => 'Anggota berhasil dihapus']);
} else {
    http_response_code(500);
    jsonResponse(['message' => 'Gagal menghapus anggota'], 500);
}
?>