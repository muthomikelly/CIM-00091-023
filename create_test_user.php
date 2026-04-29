<?php
require_once 'config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' || isset($_GET['create'])) {
    // Create test user
    $full_name = 'Test Admin';
    $email = 'admin@test.com';
    $phone = '0123456789';
    $role = 'admin';
    $password = 'password123';
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Check if email exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $message = 'Test user already exists. Email: admin@test.com, Password: password123';
    } else {
        // Insert user
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone_number, password_hash, role) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$full_name, $email, $phone, $password_hash, $role])) {
            $message = 'Test user created successfully! Email: admin@test.com, Password: password123';
        } else {
            $message = 'Failed to create test user';
        }
    }
    
    // Redirect back to test_db.php
    header('Location: test_db.php?message=' . urlencode($message));
    exit();
}

// If GET request, show form or auto create
if (isset($_GET['create'])) {
    // Auto create
    $_POST = ['create' => '1'];
    include __FILE__;
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Test User</title>
    <style>
        body { font-family: Arial; padding: 30px; background: #f0f2f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>Create Test User</h1>
        <p>This will create a test admin user with:</p>
        <ul>
            <li>Email: admin@test.com</li>
            <li>Password: password123</li>
            <li>Role: admin</li>
        </ul>
        
        <form method="post">
            <button type="submit" name="create" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">Create Test User</button>
        </form>
        
        <p><a href="test_db.php">Back to Test Page</a></p>
        
        <?php if ($message): ?>
            <p class="<?php echo strpos($message, 'success') !== false ? 'success' : 'error'; ?>"><?php echo $message; ?></p>
        <?php endif; ?>
    </div>
</body>
</html>