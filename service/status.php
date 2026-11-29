<?php
// service/status.php - memberi tahu akun.js apakah petugas sedang login
session_start();
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

echo json_encode([
    "login"    => isset($_SESSION['is_login']),
    "username" => $_SESSION['username'] ?? "Petugas"
]);