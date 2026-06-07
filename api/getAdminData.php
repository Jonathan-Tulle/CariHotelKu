<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    jsonResponse(['message' => 'Forbidden'], 403);
}

$totalBookings = $conn->query("SELECT COUNT(*) as c FROM bookings")->fetch_assoc()['c'];
$confirmed     = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status='confirmed'")->fetch_assoc()['c'];
$totalHotels   = $conn->query("SELECT COUNT(*) as c FROM hotels WHERE deleted_at IS NULL")->fetch_assoc()['c'];
$cancelReqCount= $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status='cancel_requested'")->fetch_assoc()['c'];

// Semua booking
$bookings = $conn->query("
    SELECT b.*, h.name as hotel_name, u.name as user_name 
    FROM bookings b 
    JOIN hotels h ON b.hotel_id = h.id 
    JOIN users  u ON b.user_id  = u.id 
    ORDER BY b.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

// Semua hotel aktif
$hotels = $conn->query("SELECT * FROM hotels WHERE deleted_at IS NULL")->fetch_all(MYSQLI_ASSOC);

// Daftar permintaan pembatalan
$cancelRequestList = $conn->query("
    SELECT b.*, h.name as hotel_name, u.name as user_name, u.email as user_email
    FROM bookings b 
    JOIN hotels h ON b.hotel_id = h.id 
    JOIN users  u ON b.user_id  = u.id 
    WHERE b.status = 'cancel_requested'
    ORDER BY b.created_at ASC
")->fetch_all(MYSQLI_ASSOC);

jsonResponse([
    'totalBookings'     => $totalBookings,
    'confirmedBookings' => $confirmed,
    'totalHotels'       => $totalHotels,
    'cancelRequests'    => $cancelReqCount,
    'cancelRequestList' => $cancelRequestList,
    'bookings'          => $bookings,
    'hotels'            => $hotels
]);
?>