<?php
require_once 'config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>System Test - Dawa Alert System</title>
    <style>
        body { font-family: Arial; padding: 30px; background: #f0f2f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .success { color: green; }
        .error { color: red; }
        .info { background: #e7f3ff; padding: 15px; border-radius: 5px; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f2f2f2; }
        .button { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
    </style>
</head>
<body>
    <div class='container'>";

echo "<h1>🔧 Dawa Alert System - Diagnostic Test</h1>";

// Test 1: Database Connection
echo "<h2>1. Database Connection Test</h2>";
try {
    // Test query
    $pdo->query("SELECT 1");
    echo "<p class='success'>✅ Database connected successfully to '" . DB_NAME . "'</p>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Database connection failed: " . $e->getMessage() . "</p>";
}

// Test 2: Check if users table exists
echo "<h2>2. Users Table Check</h2>";
$tables = $pdo->query("SHOW TABLES LIKE 'users'");
if ($tables->rowCount() > 0) {
    echo "<p class='success'>✅ Users table exists</p>";
    
    // Show table structure
    echo "<h3>Table Structure:</h3>";
    $columns = $pdo->query("DESCRIBE users");
    echo "<table>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($col = $columns->fetch()) {
        echo "<tr>";
        echo "<td>" . $col['Field'] . "</td>";
        echo "<td>" . $col['Type'] . "</td>";
        echo "<td>" . $col['Null'] . "</td>";
        echo "<td>" . $col['Key'] . "</td>";
        echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check for reset_token and reset_expires columns
    $has_reset_token = false;
    $has_reset_expires = false;
    $columns = $pdo->query("SHOW COLUMNS FROM users");
    while ($col = $columns->fetch()) {
        if ($col['Field'] == 'reset_token') $has_reset_token = true;
        if ($col['Field'] == 'reset_expires') $has_reset_expires = true;
    }
    
    if (!$has_reset_token) {
        echo "<p class='error'>❌ reset_token column missing! Run this SQL:</p>";
        echo "<pre style='background: #f4f4f4; padding: 10px;'>ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) NULL;</pre>";
    }
    if (!$has_reset_expires) {
        echo "<p class='error'>❌ reset_expires column missing! Run this SQL:</p>";
        echo "<pre style='background: #f4f4f4; padding: 10px;'>ALTER TABLE users ADD COLUMN reset_expires DATETIME NULL;</pre>";
    }
    
    // Count users
    $count = $pdo->query("SELECT COUNT(*) as total FROM users")->fetch();
    echo "<p><strong>Total registered users:</strong> " . $count['total'] . "</p>";
    
    // Show users if any
    if ($count['total'] > 0) {
        echo "<h3>Registered Users:</h3>";
        $users = $pdo->query("SELECT id, full_name, email, phone_number, role, created_at FROM users ORDER BY id DESC LIMIT 5")->fetchAll();
        echo "<table>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Created</th></tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . $user['id'] . "</td>";
            echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . htmlspecialchars($user['phone_number']) . "</td>";
            echo "<td>" . $user['role'] . "</td>";
            echo "<td>" . $user['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} else {
    echo "<p class='error'>❌ Users table does not exist! Please run the SQL CREATE TABLE command:</p>";
    echo "<pre style='background: #f4f4f4; padding: 10px;'>
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('doctor', 'caregiver', 'patient') NOT NULL,
    reset_token VARCHAR(255) NULL,
    reset_expires DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
</pre>";
}

// Test 3: SITE_URL
echo "<h2>3. Site URL Configuration</h2>";
echo "<div class='info'>";
echo "<p><strong>SITE_URL:</strong> " . SITE_URL . "</p>";
echo "<p><strong>Your project folder:</strong> " . str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']) . "</p>";
echo "<p><strong>Full URL to this page:</strong> " . (isset($_SERVER['HTTPS']) ? 'https' : 'http') . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]</p>";
echo "</div>";

// Test 4: Test links
echo "<h2>4. Test Your Pages</h2>";
echo "<p>Click each link to test if the page loads correctly:</p>";
echo "<div style='margin: 20px 0;'>";
echo "<a href='" . SITE_URL . "login.php' class='button' target='_blank'>Test Login Page</a>";
echo "<a href='" . SITE_URL . "register.php' class='button' target='_blank'>Test Register Page</a>";
echo "<a href='" . SITE_URL . "forgot_password.php' class='button' target='_blank'>Test Forgot Password</a>";
echo "<a href='" . SITE_URL . "dashboard.php' class='button' target='_blank'>Test Dashboard</a>";
echo "</div>";

// Test 5: PHP Information
echo "<h2>5. PHP Configuration</h2>";
echo "<div class='info'>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
echo "<p><strong>Session Status:</strong> " . (session_status() == PHP_SESSION_ACTIVE ? 'Active' : 'Not active') . "</p>";
echo "<p><strong>Server Software:</strong> " . $_SERVER['SERVER_SOFTWARE'] . "</p>";
echo "</div>";

// Test 6: Create a test user (optional)
echo "<h2>6. Create Test User</h2>";
echo "<p>Click below to create a test user (password: password123):</p>";
echo "<a href='create_test_user.php' class='button' style='background: #28a745;'>Create Test User</a>";

echo "</div></body></html>";
?>