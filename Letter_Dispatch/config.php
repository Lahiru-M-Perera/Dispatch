<?php
// config.php
session_start();

// Database configuration
$host = "localhost";
$user = "root";    // change if needed
$pass = "";        // change if needed
$dbname = "letter_dispatch_db";

// Create connection
$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ensure proper charset
$conn->set_charset("utf8mb4");

/**
 * checkLogin() - redirect to index.php if not logged in
 */
function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php");
        exit();
    }
}

/**
 * requireAdmin() - ensure logged in and role is admin; otherwise redirect
 */
function requireAdmin() {
    checkLogin();
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        // optionally send an error flag
        header("Location: home.php?error=no_permission");
        exit();
    }
}

/**
 * safeEcho - quick helper to avoid repeating htmlspecialchars
 */
function safeEcho($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
