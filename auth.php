<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function check_auth($allowed_roles = []) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php");
        exit;
    }
    
    if (!empty($allowed_roles) && !in_array($_SESSION['role'], $allowed_roles)) {
        die("Access Denied: Your role (" . htmlspecialchars($_SESSION['role']) . ") does not have permission to view this page.");
    }
}
?>