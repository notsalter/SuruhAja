<?php
require_once __DIR__ . '/../../src/bootstrap.php';
// Memulai session
session_destroy(); // Menghapus semua session
header("Location: /auth/login.php"); // Redirect ke halaman login
exit();
?>
