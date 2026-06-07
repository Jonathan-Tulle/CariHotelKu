<?php
require_once '../config.php';
header('Content-Type: application/json');

$hotel_id = $_GET['hotel_id'] ?? 0;

if (!$hotel_id) {
    echo json_encode([]);
    exit;
}

$stmt = $conn->prepare("
    SELECT r.*, u.name as user_name 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.hotel_id = ? 
    ORDER BY r.created_at DESC
");
$stmt->bind_param("i", $hotel_id);
$stmt->execute();
$result = $stmt->get_result();
$reviews = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode($reviews);
?>