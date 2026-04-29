<?php
require_once 'config.php';

$message = '';
$error = '';
$show_form = false;
$token = '';

// Check token from URL
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
    
    // Verify token is valid and not expired
    $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if ($user) {
        $show_form = true;
    } else {
        $error = 'Invalid or expired reset link. Please request a new one.';
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['token'])) {
    $token = $_POST['token'];
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    
    if (empty($password) || empty($confirm)) {
        $error = 'Please fill all fields';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        // Verify token again
        $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Hash new password
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            
            // Update password and clear token
            $update = $pdo->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
            if ($update->execute([$hashed, $user['id']])) {
                $message = "
                    <div style='background: #d4edda; padding: 20px; border-radius: 5px; text-align: center;'>
                        <h3>✅ Password Reset Successful!</h3>
                        <p>You can now login with your new password.</p>
                        <a href='login.php' style='background: #28a745; color: white; padding: 10px 20px; 
                           text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 10px;'>
                            Login Now
                        </a>
                    </div>
                ";
                $show_form = false;
            } else {
                $error = 'Error updating password. Please try again.';
            }
        } else {
            $error = 'Invalid or expired reset link. Please request a new one.';
        }
    }
    
    if ($error) {
        $show_form = true;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
    <style>
        body { font-family: Arial; background: #f0f2f5; display: flex; justify-content: center; padding: 20px; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); width: 450px; }
        h1 { text-align: center; color: #333; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type=password] { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        button { background: #28a745; color: white; border: none; padding: 12px; width: 100%; border-radius: 5px; cursor: pointer; }
        button:hover { background: #218838; }
        .error-box { background: #f8d7da; padding: 15px; border-radius: 5px; color: #721c24; margin-bottom: 20px; }
        .links { text-align: center; margin-top: 20px; }
        .links a { color: #007bff; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Reset Password</h1>
        
        <?php if ($message): ?>
            <div><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error-box">
                <?php echo $error; ?>
                <?php if (strpos($error, 'expired') !== false): ?>
                    <p style="margin-top: 10px;">
                        <a href="forgot_password.php" style="color: #721c24; font-weight: bold;">
                            Click here to request a new link →
                        </a>
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($show_form): ?>
            <form method="POST">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="password" required minlength="6" placeholder="Enter new password">
                </div>
                
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required placeholder="Confirm new password">
                </div>
                
                <button type="submit">Reset Password</button>
            </form>
        <?php endif; ?>
        
        <div class="links">
            <a href="login.php">← Back to Login</a>
        </div>
    </div>
</body>
</html>