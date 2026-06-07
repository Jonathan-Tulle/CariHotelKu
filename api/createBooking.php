<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    http_response_code(401);
    jsonResponse(['message' => 'Unauthorized'], 401);
}

$data = json_decode(file_get_contents('php://input'), true);
$hotelId = $data['hotelId'] ?? 0;
$roomName = $data['roomName'] ?? '';
$nights = $data['nights'] ?? 1;
$checkin = $data['checkin'] ?? '';
$checkout = $data['checkout'] ?? '';
$totalPrice = $data['totalPrice'] ?? 0;
$phone = $data['phone'] ?? '';

if (!$hotelId || !$roomName || !$checkin || !$checkout || !$totalPrice || !$phone) {
    http_response_code(400);
    jsonResponse(['message' => 'Data tidak lengkap'], 400);
}

$code = 'BK' . strtoupper(substr(md5(uniqid()), 0, 8));
$userId = $_SESSION['user_id'];

$stmt = $conn->prepare("INSERT INTO bookings (code, user_id, hotel_id, room_name, nights, checkin, checkout, total_price, phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("siisissis", $code, $userId, $hotelId, $roomName, $nights, $checkin, $checkout, $totalPrice, $phone);

if ($stmt->execute()) {
    jsonResponse(['code' => $code]);
} else {
    http_response_code(500);
    jsonResponse(['message' => 'Gagal menyimpan booking'], 500);
}
?>