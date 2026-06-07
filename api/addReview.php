<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    http_response_code(401);
    echo json_encode(['message' => 'Harus login sebagai customer']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$booking_id = $data['booking_id'] ?? 0;
$hotel_id = $data['hotel_id'] ?? 0;
$rating = $data['rating'] ?? 0;
$comment = $data['comment'] ?? '';
$user_id = $_SESSION['user_id'];

// Validasi
if (!$booking_id || !$hotel_id || !$rating) {
    http_response_code(400);
    echo json_encode(['message' => 'Data tidak lengkap']);
    exit;
}

// Cek apakah booking milik user dan sudah confirmed
$checkBooking = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ? AND status = 'confirmed'");
$checkBooking->bind_param("ii", $booking_id, $user_id);
$checkBooking->execute();
$result = $checkBooking->get_result();
$booking = $result->fetch_assoc();

if (!$booking) {
    http_response_code(400);
    echo json_encode(['message' => 'Booking tidak ditemukan atau belum dikonfirmasi']);
    exit;
}

// Cek apakah sudah pernah review
$checkReview = $conn->prepare("SELECT id FROM reviews WHERE booking_id = ?");
$checkReview->bind_param("i", $booking_id);
$checkReview->execute();
$checkReview->store_result();
if ($checkReview->num_rows > 0) {
    http_response_code(400);
    echo json_encode(['message' => 'Anda sudah memberikan review untuk booking ini']);
    exit;
}

if ($rating < 1 || $rating > 5) {
    http_response_code(400);
    echo json_encode(['message' => 'Rating harus antara 1-5']);
    exit;
}

// Simpan review
$stmt = $conn->prepare("INSERT INTO reviews (booking_id, user_id, hotel_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("iiiss", $booking_id, $user_id, $hotel_id, $rating, $comment);

if ($stmt->execute()) {
    // Update rata-rata rating hotel
    $updateRating = $conn->prepare("UPDATE hotels SET rating = (SELECT AVG(rating) FROM reviews WHERE hotel_id = ?) WHERE id = ?");
    $updateRating->bind_param("ii", $hotel_id, $hotel_id);
    $updateRating->execute();
    
    echo json_encode(['message' => 'Terima kasih! Review Anda telah disimpan']);
} else {
    http_response_code(500);
    echo json_encode(['message' => 'Gagal menyimpan review: ' . $conn->error]);
}
?>