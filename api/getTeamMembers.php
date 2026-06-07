<?php
require_once '../config.php';
header('Content-Type: application/json');

$result = $conn->query("SELECT * FROM team_members ORDER BY id");
$members = $result->fetch_all(MYSQLI_ASSOC);
jsonResponse($members);
?>