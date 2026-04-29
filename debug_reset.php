<?php
require_once 'config.php';

echo "<h2>🔍 Password Reset Debugger</h2>";

// Check if there's a token in URL
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    echo "<p><strong>Token from URL:</strong> " . htmlspecialchars($token) . "</p>";
    
    // Check database
    $stmt = $pdo->prepare("SELECT id, email, reset_token, reset_expires, 
                           NOW() as current_time,
                           TIMEDIFF(reset_expires, NOW()) as time_remaining
                           FROM users WHERE reset_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<p style='color:green'>✅ Token found in database!</p>";
        echo "<table border='1' cellpadding='8'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        echo "<tr><td>User ID</td><td>" . $user['id'] . "</td></tr>";
        echo "<tr><td>Email</td><td>" . $user['email'] . "</td></tr>";
        echo "<tr><td>Reset Token</td><td><small>" . $user['reset_token'] . "</small></td></tr>";
        echo "<tr><td>Expires</td><td>" . $user['reset_expires'] . "</td></tr>";
        echo "<tr><td>Current Time</td><td>" . $user['current_time'] . "</td></tr>";
        echo "<tr><td>Time Remaining</td><td>" . ($user['time_remaining'] ?: 'Expired') . "</td></tr>";
        echo "<tr><td>Status</td><td>" . (strtotime($user['reset_expires']) > time() ? '✅ Valid' : '❌ Expired') . "</td></tr>";
        echo "</table>";
        
        if (strtotime($user['reset_expires']) > time()) {
            echo "<p><a href='reset_password.php?token=" . urlencode($token) . "' style='display: inline-block; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>Continue to Reset Password →</a></p>";
        }
    } else {
        echo "<p style='color:red'>❌ Token NOT found in database!</p>";
    }
} else {
    echo "<p>No token provided. Add ?token=YOUR_TOKEN to the URL.</p>";
}

// Show all active tokens
echo "<h3>All Active Reset Tokens in Database:</h3>";
$tokens = $pdo->query("SELECT id, email, reset_token, reset_expires FROM users WHERE reset_token IS NOT NULL ORDER BY reset_expires DESC");
if ($tokens->rowCount() > 0) {
    echo "<table border='1' cellpadding='8'>";
    echo "<tr><th>ID</th><th>Email</th><th>Token (first 20 chars)</th><th>Expires</th><th>Status</th></tr>";
    while ($row = $tokens->fetch()) {
        $status = (strtotime($row['reset_expires']) > time()) ? '✅ Valid' : '❌ Expired';
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td><small>" . substr($row['reset_token'], 0, 20) . "...</small></td>";
        echo "<td>" . $row['reset_expires'] . "</td>";
        echo "<td>" . $status . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No active reset tokens found.</p>";
}