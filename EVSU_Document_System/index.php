
<?php
require_once "includes/auth.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION['role'] ?? '') === 'registrar') {
    header("Location: registrar/dashboard.php");
    exit;
}

if (($_SESSION['role'] ?? '') === 'student') {
    header("Location: students/dashboard.php");
    exit;
}

// If role is invalid
session_destroy();

header("Location: login.php");
exit;
?>
