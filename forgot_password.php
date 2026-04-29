<?php
require_once 'config.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error = 'Please enter your email address';
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Generate token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Save token to database
            $update = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE email = ?");
            if ($update->execute([$token, $expires, $email])) {
                
                // Create reset link
                $reset_link = SITE_URL . "reset_password.php?token=" . $token;
                
                // Success message with link
                $message = "
                    <div style='background: #d4edda; padding: 20px; border-radius: 10px;'>
                        <h3 style='color: #155724;'>✅ Password Reset Link</h3>
                        <p>Click the button below to reset your password:</p>
                        <p>
                            <a href='$reset_link' 
                               style='background: #28a745; color: white; padding: 12px 25px; 
                                      text-decoration: none; border-radius: 5px; display: inline-block;'>
                                Reset My Password
                            </a>
                        </p>
                        <p><small>Link expires in 1 hour</small></p>
                        <p><small>If button doesn't work, copy this link:<br>$reset_link</small></p>
                    </div>
                ";
            } else {
                $error = 'Error generating reset link. Please try again.';
            }
        } else {
            // Don't reveal if email exists
            $message = "
                <div style='background: #fff3cd; padding: 15px; border-radius: 5px; color: #856404;'>
                    If your email is registered, you will receive a reset link.
                </div>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password</title>
    <style>
        body { font-family: Arial; background: #f0f2f5; display: flex; justify-content: center; padding: 20px; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); width: 450px; }
        h1 { text-align: center; color: #333; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type=email] { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        button { background: #007bff; color: white; border: none; padding: 12px; width: 100%; border-radius: 5px; cursor: pointer; }
        button:hover { background: #0056b3; }
        .error { background: #f8d7da; padding: 10px; border-radius: 5px; color: #721c24; margin-bottom: 20px; }
        .links { text-align: center; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Forgot Password</h1>
        
        <?php if ($message): ?>
            <div><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (!isset($_POST['email']) || $error): ?>
            <form method="POST">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required placeholder="Enter your email">
                </div>
                <button type="submit">Send Reset Link</button>
            </form>
        <?php endif; ?>
        
        <div class="links">
            <a href="login.php">← Back to Login</a>
        </div>
    </div>
</body>
</html>