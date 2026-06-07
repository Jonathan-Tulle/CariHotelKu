<?php
require_once '../config.php';
header('Content-Type: application/json');

// Hanya admin yang bisa mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    jsonResponse(['message' => 'Hanya Admin yang bisa mengakses']);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ========== GET USERS (ambil daftar staff & admin) ==========
if ($action === 'get') {
    $stmt = $conn->prepare("SELECT id, name, email, role, created_at FROM users WHERE role IN ('admin', 'staff') ORDER BY FIELD(role, 'admin', 'staff'), name");
    $stmt->execute();
    $result = $stmt->get_result();
    $users = $result->fetch_all(MYSQLI_ASSOC);
    jsonResponse($users);
}

// ========== CREATE USER (tambah staff atau admin) ==========
if ($action === 'create') {
    $data = json_decode(file_get_contents('php://input'), true);
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $role = $data['role'] ?? 'staff';

    // Validasi
    if (empty($name) || empty($email) || empty($password)) {
        http_response_code(400);
        jsonResponse(['message' => 'Semua field harus diisi']);
    }

    if (strlen($password) < 6) {
        http_response_code(400);
        jsonResponse(['message' => 'Password minimal 6 karakter']);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        jsonResponse(['message' => 'Email tidak valid']);
    }

    if ($role !== 'staff' && $role !== 'admin') {
        $role = 'staff';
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

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $hashed, $role);

    if ($stmt->execute()) {
        $roleText = ($role === 'admin') ? 'Admin' : 'Staff';
        jsonResponse(['message' => "Akun $roleText berhasil ditambahkan"]);
    } else {
        http_response_code(500);
        jsonResponse(['message' => 'Gagal menambahkan akun']);
    }
}

// ========== DELETE USER (hapus staff atau admin) ==========
if ($action === 'delete') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    $currentUserId = $_SESSION['user_id'];

    // Cek jangan sampai menghapus diri sendiri
    if ($id == $currentUserId) {
        http_response_code(400);
        jsonResponse(['message' => 'Tidak bisa menghapus akun sendiri']);
    }

    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role IN ('admin', 'staff')");
    $stmt->bind_param("i", $id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        jsonResponse(['message' => 'Akun berhasil dihapus']);
    } else {
        http_response_code(404);
        jsonResponse(['message' => 'Akun tidak ditemukan']);
    }
}

// Jika action tidak dikenal
http_response_code(400);
jsonResponse(['message' => 'Action tidak dikenal']);
?>