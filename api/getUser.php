<?php
require_once '../config.php';
header('Content-Type: application/json');

if (isset($_SESSION['user_id'])) {
    jsonResponse([
        'loggedIn' => true,
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'],
        'role' => $_SESSION['role']
    ]);
} else {
    jsonResponse(['loggedIn' => false]);
}
?>