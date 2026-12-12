<?php
// auth/check_auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jo user login na hoy to sidho login page par redirect karo
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}
?>