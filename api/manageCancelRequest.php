<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    jsonResponse(['message' => 'Forbidden'], 403);
}

$data       = json_decode(file_get_contents('php://input'), true);
$booking_id = (int)($data['booking_id'] ?? 0);
$action     = $data['action'] ?? '';

if (!$booking_id || !in_array($action, ['approve', 'reject'])) {
    http_response_code(400);
    jsonResponse(['message' => 'Data tidak valid'], 400);
}

// Ambil data booking yang sedang diminta batal
$check = $conn->prepare("SELECT id, cancel_request_reason FROM bookings WHERE id = ? AND status = 'cancel_requested'");
$check->bind_param("i", $booking_id);
$check->execute();
$booking = $check->get_result()->fetch_assoc();

if (!$booking) {
    http_response_code(400);
    jsonResponse(['message' => 'Booking tidak ditemukan atau tidak dalam status menunggu pembatalan'], 400);
}

if ($action === 'approve') {
    // Setujui → ubah jadi cancelled
    $reason = 'Pembatalan disetujui oleh admin. Alasan customer: ' . $booking['cancel_request_reason'];
    $stmt   = $conn->prepare("UPDATE bookings SET status='cancelled', cancel_reason=?, cancel_request_reason=NULL WHERE id=?");
    $stmt->bind_param("si", $reason, $booking_id);
    $stmt->execute();
    jsonResponse(['message' => '✅ Pembatalan berhasil disetujui. Booking telah dibatalkan.']);
} else {
    // Tolak → kembalikan ke confirmed
    $stmt = $conn->prepare("UPDATE bookings SET status='confirmed', cancel_request_reason=NULL WHERE id=?");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    jsonResponse(['message' => '❌ Permintaan pembatalan ditolak. Booking tetap aktif.']);
}
?>