<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); } // Memulai session
session_destroy(); // Menghapus semua session
header("Location: login.php"); // Redirect ke halaman login
exit();
?>
