<?php
// service/auth.php - gerbang akses: harus login (admin maupun akun biasa)
session_start();

// Admin = akun dengan username "admin"
if (!function_exists('adalah_admin')) {
    function adalah_admin() {
        return isset($_SESSION['is_login']) && ($_SESSION['username'] ?? '') === 'admin';
    }
}

if (!isset($_SESSION['is_login'])) {
    header("Location: login.php");
    exit();
}