<?php
require_once 'config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Get system statistics
$stats = [];

// Total users by role
$roles = $pdo->query("
    SELECT role, COUNT(*) as count 
    FROM users 
    GROUP BY role
")->fetchAll();
foreach ($roles as $role) {
    $stats['users_' . $role['role']] = $role['count'];
}

// Total prescriptions
$stats['total_prescriptions'] = $pdo->query("SELECT COUNT(*) FROM prescriptions")->fetchColumn();

// Active prescriptions
$stats['active_prescriptions'] = $pdo->query("
    SELECT COUNT(*) FROM prescriptions 
    WHERE end_date >= CURDATE()
")->fetchColumn();

// Today's alerts
$stats['today_alerts'] = $pdo->query("
    SELECT COUNT(*) FROM alert_log 
    WHERE DATE(sent_at) = CURDATE()
")->fetchColumn();

// Missed medications today
$stats['missed_today'] = $pdo->query("
    SELECT COUNT(*) FROM medication_log 
    WHERE DATE(taken_at) = CURDATE() 
    AND status = 'missed'
")->fetchColumn();

// Recent registrations
$recent_users = $pdo->query("
    SELECT * FROM users 
    ORDER BY created_at DESC 
    LIMIT 10
")->fetchAll();

// Recent activity
$recent_activity = $pdo->query("
    SELECT al.*, u.full_name 
    FROM alert_log al
    JOIN users u ON al.patient_id = u.id
    ORDER BY al.sent_at DESC 
    LIMIT 20
")->fetchAll();

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'delete_user') {
            $user_id = $_POST['user_id'];
            
            // Don't allow deleting own account
            if ($user_id != $_SESSION['user_id']) {
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
                $_SESSION['message'] = 'User deleted successfully';
            }
        }
        
        elseif ($_POST['action'] == 'reset_system') {
            // Clear all data but keep users (emergency only)
            $pdo->exec("TRUNCATE TABLE prescriptions");
            $pdo->exec("TRUNCATE TABLE medication_log");
            $pdo->exec("TRUNCATE TABLE alert_log");
            $pdo->exec("TRUNCATE TABLE caregiver_patients");
            $pdo->exec("TRUNCATE TABLE patients");
            $_SESSION['message'] = 'System data cleared successfully';
        }
        
        elseif ($_POST['action'] == 'run_alerts') {
            include_once 'medication_alerts.php';
            $alerter = new MedicationAlert($pdo);
            $due = $alerter->checkDueMedications();
            $missed = $alerter->checkMissedMedications();
            $_SESSION['message'] = "Alerts run: $due reminders, $missed missed alerts";
        }
        
        header('Location: admin_dashboard.php');
        exit();
    }
}

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8f9fa; }
        .header { background: #2c3e50; color: white; padding: 20px; }
        .nav { background: #34495e; overflow: hidden; }
        .nav a { float: left; display: block; color: white; text-align: center; padding: 14px 20px; text-decoration: none; }
        .nav a:hover { background: #2c3e50; }
        .nav a.right { float: right; }
        .nav a.active { background: #e74c3c; }
        .container { max-width: 1400px; margin: 20px auto; padding: 0 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .stat-card h3 { color: #7f8c8d; font-size: 14px; margin-bottom: 10px; }
        .stat-card .number { font-size: 36px; font-weight: bold; color: #2c3e50; }
        .stat-card .sub { color: #7f8c8d; font-size: 12px; margin-top: 5px; }
        .card { background: white; border-radius: 10px; padding: 25px; margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #2c3e50; margin-bottom: 20px; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #34495e; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #e0e0e0; }
        tr:hover { background: #f8f9fa; }
        .btn { padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; }
        .btn-primary { background: #3498db; color: white; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-warning { background: #f39c12; color: white; }
        .btn-success { background: #27ae60; color: white; }
        .message { padding: 15px; border-radius: 8px; margin-bottom: 20px; background: #d4edda; color: #155724; }
        .role-badge { padding: 3px 10px; border-radius: 15px; font-size: 12px; color: white; }
        .role-doctor { background: #3498db; }
        .role-patient { background: #27ae60; }
        .role-caregiver { background: #f39c12; }
        .role-admin { background: #e74c3c; }
        .control-panel { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .control-item { background: #f8f9fa; padding: 15px; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>⚙️ Admin Control Panel - <?php echo SITE_NAME; ?></h1>
    </div>
    
    <div class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="admin_dashboard.php" class="active">Admin Panel</a>
        <a href="register.php">Register User</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="right">Logout</a>
    </div>
    
    <div class="container">
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <!-- System Statistics -->
        <h2>System Overview</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Users</h3>
                <div class="number"><?php echo array_sum($stats); ?></div>
                <div class="sub">
                    👨‍⚕️ Doctors: <?php echo $stats['users_doctor'] ?? 0; ?> | 
                    👤 Patients: <?php echo $stats['users_patient'] ?? 0; ?> | 
                    👥 Caregivers: <?php echo $stats['users_caregiver'] ?? 0; ?>
                </div>
            </div>
            
            <div class="stat-card">
                <h3>Prescriptions</h3>
                <div class="number"><?php echo $stats['total_prescriptions']; ?></div>
                <div class="sub">Active: <?php echo $stats['active_prescriptions']; ?></div>
            </div>
            
            <div class="stat-card">
                <h3>Today's Alerts</h3>
                <div class="number"><?php echo $stats['today_alerts']; ?></div>
                <div class="sub">Missed: <?php echo $stats['missed_today']; ?></div>
            </div>
            
            <div class="stat-card">
                <h3>System Health</h3>
                <div class="number">
                    <span style="color: #27ae60;">●</span>
                </div>
                <div class="sub">All systems operational</div>
            </div>
        </div>
        
        <!-- Control Panel -->
        <div class="card">
            <h2>System Controls</h2>
            <div class="control-panel">
                <div class="control-item">
                    <h3>Alert System</h3>
                    <p>Run medication alerts manually</p>
                    <form method="POST">
                        <input type="hidden" name="action" value="run_alerts">
                        <button type="submit" class="btn btn-primary">Run Alerts Now</button>
                    </form>
                </div>
                
                <div class="control-item">
                    <h3>Database Backup</h3>
                    <p>Create backup of all data</p>
                    <button class="btn btn-success" onclick="alert('Backup feature coming soon!')">Create Backup</button>
                </div>
                
                <div class="control-item">
                    <h3>System Logs</h3>
                    <p>View system error logs</p>
                    <button class="btn btn-warning" onclick="alert('Log viewer coming soon!')">View Logs</button>
                </div>
                
                <div class="control-item">
                    <h3>Emergency Reset</h3>
                    <p style="color: #e74c3c;">⚠️ Clear all system data</p>
                    <form method="POST" onsubmit="return confirm('Are you sure? This will delete ALL prescription data!');">
                        <input type="hidden" name="action" value="reset_system">
                        <button type="submit" class="btn btn-danger">Reset System</button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Recent Users -->
        <div class="card">
            <h2>Recent Registrations</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_users as $user): ?>
                    <tr>
                        <td>#<?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['phone_number']); ?></td>
                        <td>
                            <span class="role-badge role-<?php echo $user['role']; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                        <td>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this user?');">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="btn btn-danger" style="padding: 3px 8px;">Delete</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Recent Alerts -->
        <div class="card">
            <h2>Recent Alert Activity</h2>
            <table>
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Patient</th>
                        <th>Alert Type</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_activity as $alert): ?>
                    <tr>
                        <td><?php echo date('M j, g:i A', strtotime($alert['sent_at'])); ?></td>
                        <td><?php echo htmlspecialchars($alert['full_name']); ?></td>
                        <td>
                            <?php 
                            $types = [
                                'reminder' => '⏰ Reminder',
                                'missed' => '⚠️ Missed',
                                'escalation' => '🚨 Escalation'
                            ];
                            echo $types[$alert['alert_type']] ?? $alert['alert_type'];
                            ?>
                        </td>
                        <td>
                            <span style="color: <?php echo $alert['alert_type'] == 'missed' ? '#e74c3c' : '#27ae60'; ?>">
                                ● Sent
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- System Information -->
        <div class="card">
            <h2>System Information</h2>
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                <div>
                    <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
                    <p><strong>Database:</strong> MySQL <?php 
                        $version = $pdo->query("SELECT VERSION()")->fetchColumn();
                        echo $version;
                    ?></p>
                    <p><strong>Server:</strong> <?php echo $_SERVER['SERVER_SOFTWARE']; ?></p>
                </div>
                <div>
                    <p><strong>System Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
                    <p><strong>Timezone:</strong> <?php echo date_default_timezone_get(); ?></p>
                    <p><strong>Last Cron Run:</strong> 
                        <?php 
                        $last_cron = $pdo->query("SELECT MAX(sent_at) FROM alert_log")->fetchColumn();
                        echo $last_cron ? date('M j, g:i A', strtotime($last_cron)) : 'Never';
                        ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>