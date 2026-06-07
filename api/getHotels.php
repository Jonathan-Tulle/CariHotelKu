<?php
require_once '../config.php';
header('Content-Type: application/json');

$result = $conn->query("SELECT * FROM hotels WHERE deleted_at IS NULL ORDER BY rating DESC");
$hotels = $result->fetch_all(MYSQLI_ASSOC);
jsonResponse($hotels);
?>