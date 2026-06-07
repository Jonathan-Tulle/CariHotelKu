<?php
require_once '../config.php';
session_destroy();
jsonResponse(['message' => 'Logged out']);
?>