<?php
// ====================== CONFIG.PHP ======================
// Prevent multiple session starts
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    // NOTE: session_regenerate_id() moved to login.php only
    // Calling it on every page load can wipe $_SESSION data mid-request
}

// Database Connection
$host = 'localhost';
$dbname = 'mijares_colleges';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    die("Database Connection Failed: " . htmlspecialchars($e->getMessage()));
}

// Constants
if (!defined('TUITION_PER_UNIT')) {
    define('TUITION_PER_UNIT', 650.00);
}

// CSRF Token Generator
if (!function_exists('generateCSRF')) {
    function generateCSRF()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

// CSRF Token Verifier
if (!function_exists('verifyCSRF')) {
    function verifyCSRF($token)
    {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

// Make $pdo available globally
global $pdo;
?>