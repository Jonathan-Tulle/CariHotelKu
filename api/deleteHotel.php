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

// Mulai transaksi agar konsisten
$conn->begin_transaction();

try {
    // 1. Soft delete hotel
    $stmt = $conn->prepare("UPDATE hotels SET deleted_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    // 2. Batalkan semua booking yang masih confirmed untuk hotel ini
    $cancelReason = "Hotel telah dihapus oleh admin. Booking otomatis dibatalkan.";
    $stmt2 = $conn->prepare("UPDATE bookings SET status = 'cancelled', cancel_reason = ? WHERE hotel_id = ? AND status = 'confirmed'");
    $stmt2->bind_param("si", $cancelReason, $id);
    $stmt2->execute();
    $cancelledCount = $stmt2->affected_rows;
    
    $conn->commit();
    
    jsonResponse([
        'message' => 'Hotel berhasil dihapus dan ' . $cancelledCount . ' booking dibatalkan',
        'cancelled_bookings' => $cancelledCount
    ]);
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    jsonResponse(['message' => 'Gagal menghapus hotel: ' . $e->getMessage()], 500);
}
?>