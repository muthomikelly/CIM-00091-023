<?php
require_once 'config.php';

// Remove admin check temporarily for testing
// We'll add proper role-based access later

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($full_name) || empty($email) || empty($phone) || empty($password) || empty($role)) {
        $error = 'All fields are required';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email already registered';
        } else {
            // Check if phone exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE phone_number = ?");
            $stmt->execute([$phone]);
            if ($stmt->fetch()) {
                $error = 'Phone number already registered';
            } else {
                // Hash password
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone_number, password_hash, role) VALUES (?, ?, ?, ?, ?)");
                if ($stmt->execute([$full_name, $email, $phone, $password_hash, $role])) {
                    $message = 'Registration successful! You can now <a href="login.php">login</a>.';
                } else {
                    $error = 'Registration failed';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo SITE_NAME; ?></title>
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container { 
            max-width: 500px; 
            width: 100%;
            margin: 0 auto; 
            background: white; 
            padding: 40px; 
            border-radius: 20px; 
            box-shadow: 0 20px 60px rgba(0,0,0,0.3); 
        }
        
        h1 { 
            text-align: center; 
            margin-bottom: 10px; 
            color: #333;
            font-size: 28px;
        }
        
        h2 { 
            text-align: center; 
            margin-bottom: 30px; 
            color: #666; 
            font-size: 16px;
            font-weight: normal;
        }
        
        .form-group { 
            margin-bottom: 20px; 
        }
        
        label { 
            display: block; 
            margin-bottom: 8px; 
            color: #555;
            font-weight: 600;
            font-size: 14px;
        }
        
        input, select { 
            width: 100%; 
            padding: 12px 15px; 
            border: 2px solid #e0e0e0; 
            border-radius: 10px; 
            font-size: 16px;
            transition: border-color 0.3s;
            font-family: inherit;
        }
        
        input:focus, select:focus { 
            outline: none; 
            border-color: #667eea; 
        }
        
        button { 
            width: 100%; 
            padding: 14px; 
            background: #667eea; 
            color: white; 
            border: none; 
            border-radius: 10px; 
            font-size: 16px; 
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
        }
        
        button:hover { 
            background: #764ba2; 
        }
        
        .message { 
            padding: 15px; 
            margin-bottom: 20px; 
            border-radius: 10px; 
        }
        
        .success { 
            background: #d4edda; 
            color: #155724; 
            border: 2px solid #c3e6cb; 
        }
        
        .error { 
            background: #f8d7da; 
            color: #721c24; 
            border: 2px solid #f5c6cb; 
        }
        
        .links { 
            text-align: center; 
            margin-top: 25px;
            padding-top: 25px;
            border-top: 2px solid #f0f0f0;
        }
        
        .links a { 
            color: #667eea; 
            text-decoration: none; 
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .links a:hover { 
            color: #764ba2;
            text-decoration: underline;
        }
        
        .info-text { 
            font-size: 12px; 
            color: #999; 
            margin-top: 5px; 
        }
        
        .role-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 12px;
            background: #f0f0f0;
            color: #666;
        }
        
        /* Password strength indicator */
        .password-strength {
            height: 5px;
            margin-top: 8px;
            border-radius: 3px;
            background: #e0e0e0;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s, background 0.3s;
        }
        
        .strength-bar.weak { background: #e74c3c; width: 33.33%; }
        .strength-bar.medium { background: #f39c12; width: 66.66%; }
        .strength-bar.strong { background: #27ae60; width: 100%; }
        
        /* Responsive design */
        @media (max-width: 600px) {
            .container {
                padding: 25px;
            }
            
            h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏥 <?php echo SITE_NAME; ?></h1>
        <h2>Create New Account</h2>
        
        <?php if ($message): ?>
            <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" id="registrationForm">
            <div class="form-group">
                <label for="full_name">👤 Full Name</label>
                <input type="text" id="full_name" name="full_name" 
                       value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" 
                       placeholder="Enter your full name" 
                       required>
            </div>
            
            <div class="form-group">
                <label for="email">📧 Email Address</label>
                <input type="email" id="email" name="email" 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                       placeholder="you@example.com" 
                       required>
            </div>
            
            <div class="form-group">
                <label for="phone">📱 Phone Number</label>
                <input type="tel" id="phone" name="phone" 
                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" 
                       placeholder="0712345678" 
                       required>
                <div class="info-text">Used for SMS reminders</div>
            </div>
            
            <div class="form-group">
                <label for="role">🔰 I am registering as:</label>
                <select id="role" name="role" required>
                    <option value="">Select your role</option>
                    <option value="Admin" <?php echo (isset($_POST['role']) && $_POST['role'] == 'doctor') ? 'selected' : ''; ?>>🧞‍♂️ Admin</option>
                    <option value="doctor" <?php echo (isset($_POST['role']) && $_POST['role'] == 'doctor') ? 'selected' : ''; ?>>👨‍⚕️ Doctor</option>
                    <option value="caregiver" <?php echo (isset($_POST['role']) && $_POST['role'] == 'caregiver') ? 'selected' : ''; ?>>👥 Caregiver</option>
                    <option value="patient" <?php echo (isset($_POST['role']) && $_POST['role'] == 'patient') ? 'selected' : ''; ?>>👤 Patient</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="password">🔑 Password</label>
                <input type="password" id="password" name="password" 
                       placeholder="At least 6 characters" 
                       onkeyup="checkPasswordStrength(this.value)" 
                       required>
                <div class="password-strength">
                    <div class="strength-bar" id="strengthBar"></div>
                </div>
                <div class="info-text" id="strengthText"></div>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">✓ Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" 
                       placeholder="Re-enter password" 
                       onkeyup="checkPasswordMatch()" 
                       required>
                <div class="info-text" id="matchMessage"></div>
            </div>
            
            <button type="submit">Create Account</button>
        </form>
        
        <div class="links">
            <p>Already have an account? <a href="login.php">Login here</a></p>
        </div>
    </div>
    
    <script>
        function checkPasswordStrength(password) {
            const strengthBar = document.getElementById('strengthBar');
            const strengthText = document.getElementById('strengthText');
            
            // Remove all classes
            strengthBar.className = 'strength-bar';
            
            if (password.length === 0) {
                strengthBar.style.width = '0%';
                strengthText.innerHTML = '';
                return;
            }
            
            // Check password strength
            let strength = 0;
            
            // Length check
            if (password.length >= 8) strength++;
            if (password.length >= 12) strength++;
            
            // Character variety checks
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^a-zA-Z0-9]/.test(password)) strength++;
            
            // Determine strength level
            if (strength < 3) {
                strengthBar.classList.add('weak');
                strengthText.innerHTML = 'Weak password';
                strengthText.style.color = '#e74c3c';
            } else if (strength < 5) {
                strengthBar.classList.add('medium');
                strengthText.innerHTML = 'Medium password';
                strengthText.style.color = '#f39c12';
            } else {
                strengthBar.classList.add('strong');
                strengthText.innerHTML = 'Strong password';
                strengthText.style.color = '#27ae60';
            }
        }
        
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            const matchMessage = document.getElementById('matchMessage');
            
            if (confirm.length === 0) {
                matchMessage.innerHTML = '';
                return;
            }
            
            if (password === confirm) {
                matchMessage.innerHTML = '✓ Passwords match';
                matchMessage.style.color = '#27ae60';
            } else {
                matchMessage.innerHTML = '✗ Passwords do not match';
                matchMessage.style.color = '#e74c3c';
            }
        }
        
        // Form validation before submit
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            
            if (password !== confirm) {
                e.preventDefault();
                alert('Passwords do not match!');
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
            }
        });
    </script>
</body>
</html>