<?php
// ============================================
// ERROR REPORTING - Turn on for development
// ============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// DATABASE CONFIGURATION
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'dawa_alert_system');
define('DB_USER', 'root');
define('DB_PASS', ''); // Empty for XAMPP

// ============================================
// TIMEZONE SETTING - IMPORTANT for token expiry
// ============================================
date_default_timezone_set('Africa/Nairobi'); // Change to your timezone

// ============================================
// SITE URL CONFIGURATION - AUTOMATIC DETECTION
// ============================================
$script_name = $_SERVER['SCRIPT_NAME'];
$folder_path = str_replace(basename($script_name), '', $script_name);
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];

define('SITE_URL', $protocol . $host . $folder_path);
define('SITE_NAME', 'Dawa Alert System');

// ============================================
// SESSION START
// ============================================
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// ============================================
// DATABASE CONNECTION
// ============================================
try {
    $pdo = new PDO(
        "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", 
        DB_USER, 
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// ============================================
// HELPER FUNCTIONS FOR PASSWORD RESET
// ============================================

/**
 * Generate a secure reset token
 */
function generateResetToken() {
    return bin2hex(random_bytes(32));
}

/**
 * Validate a reset token
 */
function validateResetToken($token) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id, email FROM users 
                           WHERE reset_token = ? AND reset_expires > NOW()");
    $stmt->execute([$token]);
    return $stmt->fetch();
}

// ============================================
// DEBUG INFO - Remove in production
// ============================================
echo "<!-- System Ready: " . date('Y-m-d H:i:s') . " -->";
?>