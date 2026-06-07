<?php
require_once '../config.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

// Validasi input
if (empty($name) || empty($email) || empty($password)) {
    http_response_code(400);
    jsonResponse(['message' => 'Semua field harus diisi']);
}

if (strlen($name) < 3) {
    http_response_code(400);
    jsonResponse(['message' => 'Nama lengkap minimal 3 karakter']);
}

if (!preg_match('/^[a-zA-Z\s]+$/', $name)) {
    http_response_code(400);
    jsonResponse(['message' => 'Nama hanya boleh berisi huruf dan spasi']);
}

if (strlen($password) < 6) {
    http_response_code(400);
    jsonResponse(['message' => 'Password minimal 6 karakter']);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    jsonResponse(['message' => 'Email tidak valid']);
}

// Cek email sudah terdaftar
$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    http_response_code(400);
    jsonResponse(['message' => 'Email sudah terdaftar']);
}

// Hanya customer yang bisa daftar sendiri
$hashed = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'customer')");
$stmt->bind_param("sss", $name, $email, $hashed);

if ($stmt->execute()) {
    jsonResponse(['message' => 'Pendaftaran berhasil! Silakan login.']);
} else {
    http_response_code(500);
    jsonResponse(['message' => 'Gagal registrasi']);
}
?>