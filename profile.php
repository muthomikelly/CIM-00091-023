<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$message = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        // Update profile
        if ($_POST['action'] == 'update_profile') {
            $full_name = trim($_POST['full_name']);
            $phone = trim($_POST['phone_number']);
            $email = trim($_POST['email']);
            
            // Check if email already exists (excluding current user)
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check->execute([$email, $_SESSION['user_id']]);
            if ($check->fetch()) {
                $error = 'Email already used by another account';
            } else {
                $update = $pdo->prepare("UPDATE users SET full_name = ?, phone_number = ?, email = ? WHERE id = ?");
                if ($update->execute([$full_name, $phone, $email, $_SESSION['user_id']])) {
                    $_SESSION['user_name'] = $full_name;
                    $message = 'Profile updated successfully!';
                    
                    // Refresh user data
                    $stmt->execute([$_SESSION['user_id']]);
                    $user = $stmt->fetch();
                }
            }
        }
        
        // Change password
        elseif ($_POST['action'] == 'change_password') {
            $current = $_POST['current_password'];
            $new = $_POST['new_password'];
            $confirm = $_POST['confirm_password'];
            
            if (empty($current) || empty($new) || empty($confirm)) {
                $error = 'All password fields are required';
            } elseif ($new !== $confirm) {
                $error = 'New passwords do not match';
            } elseif (strlen($new) < 6) {
                $error = 'New password must be at least 6 characters';
            } else {
                // Verify current password
                if (password_verify($current, $user['password_hash'])) {
                    $new_hash = password_hash($new, PASSWORD_DEFAULT);
                    $update = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                    if ($update->execute([$new_hash, $_SESSION['user_id']])) {
                        $message = 'Password changed successfully!';
                    }
                } else {
                    $error = 'Current password is incorrect';
                }
            }
        }
        
        // Update notification preferences
        elseif ($_POST['action'] == 'update_preferences') {
            $sms_alerts = isset($_POST['sms_alerts']) ? 1 : 0;
            $email_alerts = isset($_POST['email_alerts']) ? 1 : 0;
            $reminder_time = $_POST['reminder_time'];
            
            // Check if preferences exist
            $check = $pdo->prepare("SELECT id FROM user_preferences WHERE user_id = ?");
            $check->execute([$_SESSION['user_id']]);
            
            if ($check->fetch()) {
                $update = $pdo->prepare("UPDATE user_preferences SET sms_alerts = ?, email_alerts = ?, reminder_time = ? WHERE user_id = ?");
                $update->execute([$sms_alerts, $email_alerts, $reminder_time, $_SESSION['user_id']]);
            } else {
                $insert = $pdo->prepare("INSERT INTO user_preferences (user_id, sms_alerts, email_alerts, reminder_time) VALUES (?, ?, ?, ?)");
                $insert->execute([$_SESSION['user_id'], $sms_alerts, $email_alerts, $reminder_time]);
            }
            
            $message = 'Preferences updated successfully!';
        }
    }
}

// Get user preferences
$prefs = $pdo->prepare("SELECT * FROM user_preferences WHERE user_id = ?");
$prefs->execute([$_SESSION['user_id']]);
$preferences = $prefs->fetch() ?: ['sms_alerts' => 1, 'email_alerts' => 1, 'reminder_time' => '08:00:00'];

// Get activity log
$logs = $pdo->prepare("
    SELECT * FROM user_activity 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$logs->execute([$_SESSION['user_id']]);
$activities = $logs->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?php echo SITE_NAME; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8f9fa; }
        .header { background: #2c3e50; color: white; padding: 20px; }
        .nav { background: #34495e; overflow: hidden; }
        .nav a { float: left; display: block; color: white; text-align: center; padding: 14px 20px; text-decoration: none; }
        .nav a:hover { background: #2c3e50; }
        .nav a.right { float: right; }
        .nav a.active { background: #3498db; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .profile-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
        .card { background: white; border-radius: 10px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #2c3e50; margin-bottom: 20px; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #34495e; }
        input, select { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 16px; }
        input:focus, select:focus { outline: none; border-color: #3498db; }
        .btn { background: #3498db; color: white; padding: 12px 25px; border: none; border-radius: 8px; font-size: 16px; cursor: pointer; }
        .btn:hover { background: #2980b9; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #229954; }
        .message { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info-card { background: #f8f9fa; border-radius: 8px; padding: 15px; margin-bottom: 15px; }
        .info-label { font-size: 12px; color: #7f8c8d; margin-bottom: 5px; }
        .info-value { font-size: 18px; font-weight: bold; color: #2c3e50; }
        .role-badge { display: inline-block; padding: 5px 15px; background: #3498db; color: white; border-radius: 20px; font-size: 14px; }
        .checkbox-group { display: flex; gap: 20px; }
        .checkbox-label { display: flex; align-items: center; gap: 10px; cursor: pointer; }
        .checkbox-label input { width: auto; }
        .activity-item { padding: 10px; border-bottom: 1px solid #f0f0f0; }
        .activity-item:last-child { border-bottom: none; }
        .activity-time { font-size: 12px; color: #7f8c8d; }
        .tab-buttons { display: flex; gap: 10px; margin-bottom: 20px; }
        .tab-btn { padding: 10px 20px; background: #f8f9fa; border: none; border-radius: 5px; cursor: pointer; }
        .tab-btn.active { background: #3498db; color: white; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>
</head>
<body>
    <div class="header">
        <h1>👤 My Profile - <?php echo SITE_NAME; ?></h1>
    </div>
    
    <div class="nav">
        <a href="dashboard.php">Dashboard</a>
        <?php if ($user['role'] == 'doctor'): ?>
            <a href="add_patient.php">Manage Patients</a>
            <a href="prescriptions.php">Prescriptions</a>
        <?php elseif ($user['role'] == 'patient'): ?>
            <a href="my_medications.php">My Medications</a>
        <?php elseif ($user['role'] == 'caregiver'): ?>
            <a href="my_patients.php">My Patients</a>
        <?php endif; ?>
        <a href="profile.php" class="active">Profile</a>
        <a href="logout.php" class="right">Logout</a>
    </div>
    
    <div class="container">
        <?php if ($message): ?>
            <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="tab-buttons">
            <button class="tab-btn active" onclick="showTab('profile')">Profile Info</button>
            <button class="tab-btn" onclick="showTab('security')">Security</button>
            <button class="tab-btn" onclick="showTab('preferences')">Preferences</button>
            <button class="tab-btn" onclick="showTab('activity')">Activity Log</button>
        </div>
        
        <!-- Profile Tab -->
        <div id="profile" class="tab-content active">
            <div class="profile-grid">
                <div class="card">
                    <h2>Personal Information</h2>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number']); ?>" required>
                        </div>
                        
                        <button type="submit" class="btn">Update Profile</button>
                    </form>
                </div>
                
                <div class="card">
                    <h2>Account Summary</h2>
                    <div class="info-card">
                        <div class="info-label">Account Type</div>
                        <div class="info-value">
                            <span class="role-badge"><?php echo ucfirst($user['role']); ?></span>
                        </div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Member Since</div>
                        <div class="info-value"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Last Login</div>
                        <div class="info-value"><?php echo isset($_SESSION['last_login']) ? $_SESSION['last_login'] : 'First login'; ?></div>
                    </div>
                    
                    <div class="info-card">
                        <div class="info-label">Account Status</div>
                        <div class="info-value">
                            <span style="color: #27ae60;">● Active</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Security Tab -->
        <div id="security" class="tab-content">
            <div class="card">
                <h2>Change Password</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" required minlength="6">
                        <small style="color: #7f8c8d;">Minimum 6 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-success">Change Password</button>
                </form>
            </div>
            
            <div class="card">
                <h2>Security Settings</h2>
                <form method="POST">
                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="two_factor" <?php echo isset($preferences['two_factor']) && $preferences['two_factor'] ? 'checked' : ''; ?>>
                            Enable Two-Factor Authentication
                        </label>
                        
                        <label class="checkbox-label">
                            <input type="checkbox" name="login_alerts" <?php echo isset($preferences['login_alerts']) && $preferences['login_alerts'] ? 'checked' : ''; ?>>
                            Login Alerts via Email
                        </label>
                    </div>
                    
                    <button type="submit" class="btn" style="margin-top: 20px;" name="action" value="security_settings">Save Settings</button>
                </form>
            </div>
        </div>
        
        <!-- Preferences Tab -->
        <div id="preferences" class="tab-content">
            <div class="card">
                <h2>Notification Preferences</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="update_preferences">
                    
                    <div class="form-group">
                        <label>Alert Methods</label>
                        <div class="checkbox-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="sms_alerts" <?php echo $preferences['sms_alerts'] ? 'checked' : ''; ?>>
                                📱 SMS Alerts
                            </label>
                            
                            <label class="checkbox-label">
                                <input type="checkbox" name="email_alerts" <?php echo $preferences['email_alerts'] ? 'checked' : ''; ?>>
                                📧 Email Alerts
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Preferred Reminder Time</label>
                        <input type="time" name="reminder_time" value="<?php echo $preferences['reminder_time']; ?>">
                        <small style="color: #7f8c8d;">Daily reminder time for medications</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Reminder Frequency</label>
                        <select name="reminder_frequency">
                            <option value="15" <?php echo ($preferences['reminder_frequency'] ?? 15) == 15 ? 'selected' : ''; ?>>15 minutes before</option>
                            <option value="30" <?php echo ($preferences['reminder_frequency'] ?? 15) == 30 ? 'selected' : ''; ?>>30 minutes before</option>
                            <option value="60" <?php echo ($preferences['reminder_frequency'] ?? 15) == 60 ? 'selected' : ''; ?>>1 hour before</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn">Save Preferences</button>
                </form>
            </div>
            
            <div class="card">
                <h2>Connected Accounts</h2>
                <p style="color: #7f8c8d; margin-bottom: 20px;">Connect your accounts for easier access</p>
                
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button class="btn" style="background: #4267B2;" onclick="alert('Google integration coming soon!')">
                        🔴 Connect Google
                    </button>
                    <button class="btn" style="background: #1DA1F2;" onclick="alert('Facebook integration coming soon!')">
                        🔵 Connect Facebook
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Activity Tab -->
        <div id="activity" class="tab-content">
            <div class="card">
                <h2>Recent Activity</h2>
                
                <?php if (empty($activities)): ?>
                    <p style="color: #7f8c8d; text-align: center; padding: 40px;">No recent activity</p>
                <?php else: ?>
                    <?php foreach ($activities as $activity): ?>
                        <div class="activity-item">
                            <div style="display: flex; justify-content: space-between;">
                                <span>
                                    <?php 
                                    $icons = [
                                        'login' => '🔓',
                                        'logout' => '🔒',
                                        'prescription' => '💊',
                                        'profile_update' => '✏️',
                                        'password_change' => '🔑'
                                    ];
                                    echo ($icons[$activity['activity_type']] ?? '📝') . ' ';
                                    echo htmlspecialchars($activity['description']);
                                    ?>
                                </span>
                                <span class="activity-time">
                                    <?php echo date('M j, g:i A', strtotime($activity['created_at'])); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <h2>Login History</h2>
                <table style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Date/Time</th>
                            <th>IP Address</th>
                            <th>Device</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $logins = $pdo->prepare("SELECT * FROM login_history WHERE user_id = ? ORDER BY login_time DESC LIMIT 5");
                        $logins->execute([$_SESSION['user_id']]);
                        while ($login = $logins->fetch()):
                        ?>
                        <tr>
                            <td><?php echo date('M j, Y g:i A', strtotime($login['login_time'])); ?></td>
                            <td><?php echo $login['ip_address']; ?></td>
                            <td><?php echo htmlspecialchars($login['user_agent']); ?></td>
                            <td><span style="color: #27ae60;">✓ Success</span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked button
            event.target.classList.add('active');
        }
    </script>
</body>
</html>