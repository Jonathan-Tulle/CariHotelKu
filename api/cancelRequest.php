<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    http_response_code(401);
    jsonResponse(['message' => 'Unauthorized'], 401);
}

$data       = json_decode(file_get_contents('php://input'), true);
$booking_id = (int)($data['booking_id'] ?? 0);
$reason     = trim($data['reason'] ?? '');

if (!$booking_id || !$reason) {
    http_response_code(400);
    jsonResponse(['message' => 'Data tidak lengkap'], 400);
}

$user_id = $_SESSION['user_id'];

// Pastikan booking milik user ini & statusnya confirmed
$check = $conn->prepare("SELECT id, checkin, status FROM bookings WHERE id = ? AND user_id = ? AND status = 'confirmed'");
$check->bind_param("ii", $booking_id, $user_id);
$check->execute();
$booking = $check->get_result()->fetch_assoc();

if (!$booking) {
    http_response_code(400);
    jsonResponse(['message' => 'Booking tidak ditemukan atau tidak dapat dibatalkan'], 400);
}

// Tidak bisa batalkan kalau sudah lewat tanggal check-in
if ($booking['checkin'] < date('Y-m-d')) {
    http_response_code(400);
    jsonResponse(['message' => 'Tidak bisa membatalkan booking yang tanggal check-in sudah berlalu'], 400);
}

$stmt = $conn->prepare("UPDATE bookings SET status = 'cancel_requested', cancel_request_reason = ? WHERE id = ? AND user_id = ?");
$stmt->bind_param("sii", $reason, $booking_id, $user_id);

if ($stmt->execute()) {
    jsonResponse(['message' => 'Permintaan pembatalan berhasil dikirim. Menunggu konfirmasi admin.']);
} else {
    http_response_code(500);
    jsonResponse(['message' => 'Gagal mengirim permintaan'], 500);
}
?>