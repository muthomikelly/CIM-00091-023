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

// If user not found in database, destroy session
if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit();
}

// If admin, redirect to admin dashboard
if ($user['role'] == 'admin') {
    header('Location: admin_dashboard.php');
    exit();
}

// Get role-specific data
$stats = [];
if ($user['role'] == 'doctor') {
    // Get doctor stats
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM patients WHERE doctor_id = ?");
    $stmt->execute([$user['id']]);
    $stats['total_patients'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM prescriptions WHERE doctor_id = ?");
    $stmt->execute([$user['id']]);
    $stats['total_prescriptions'] = $stmt->fetch()['total'];
    
} elseif ($user['role'] == 'patient') {
    // Get patient stats
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM prescriptions WHERE patient_id = ? AND end_date >= CURDATE()");
    $stmt->execute([$user['id']]);
    $stats['active_medications'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM prescriptions WHERE patient_id = ?");
    $stmt->execute([$user['id']]);
    $stats['total_prescriptions'] = $stmt->fetch()['total'];
    
    // Get doctor name
    $stmt = $pdo->prepare("
        SELECT u.full_name 
        FROM patients p 
        JOIN users u ON p.doctor_id = u.id 
        WHERE p.patient_id = ?
        LIMIT 1
    ");
    $stmt->execute([$user['id']]);
    $doctor = $stmt->fetch();
    $stats['doctor_name'] = $doctor ? $doctor['full_name'] : 'Not assigned';
    
} elseif ($user['role'] == 'caregiver') {
    // Get caregiver stats
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM caregiver_patients WHERE caregiver_id = ?");
    $stmt->execute([$user['id']]);
    $stats['total_patients'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM caregiver_patients cp
        JOIN prescriptions p ON cp.patient_id = p.patient_id
        WHERE cp.caregiver_id = ? AND p.end_date >= CURDATE()
    ");
    $stmt->execute([$user['id']]);
    $stats['active_medications'] = $stmt->fetch()['total'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8f9fa; }
        .header { background: #2c3e50; color: white; padding: 20px; }
        .nav { background: #34495e; overflow: hidden; }
        .nav a { float: left; display: block; color: white; text-align: center; padding: 14px 20px; text-decoration: none; }
        .nav a:hover { background: #2c3e50; }
        .nav a.right { float: right; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .welcome-card { background: white; border-radius: 10px; padding: 30px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card.doctor { border-left: 4px solid #3498db; }
        .stat-card.patient { border-left: 4px solid #27ae60; }
        .stat-card.caregiver { border-left: 4px solid #f39c12; }
        .stat-icon { font-size: 40px; margin-bottom: 15px; }
        .stat-value { font-size: 32px; font-weight: bold; color: #2c3e50; }
        .stat-label { color: #7f8c8d; margin-top: 5px; }
        .action-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 30px; }
        .action-card { background: #f8f9fa; border-radius: 8px; padding: 20px; text-align: center; text-decoration: none; color: #2c3e50; transition: all 0.2s; }
        .action-card:hover { background: #3498db; color: white; transform: scale(1.05); }
        .action-icon { font-size: 30px; margin-bottom: 10px; }
        .quick-info { background: #f8f9fa; border-radius: 10px; padding: 20px; margin-top: 30px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏥 <?php echo SITE_NAME; ?></h1>
    </div>
    
    <div class="nav">
        <a href="dashboard.php">Home</a>
        <?php if ($user['role'] == 'doctor'): ?>
            <a href="add_patient.php">Manage Patients</a>
            <a href="prescriptions.php">Prescriptions</a>
        <?php elseif ($user['role'] == 'patient'): ?>
            <a href="my_medications.php">My Medications</a>
        <?php elseif ($user['role'] == 'caregiver'): ?>
            <a href="my_patients.php">My Patients</a>
            <a href="prescriptions.php">View Prescriptions</a>
        <?php endif; ?>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="right">Logout</a>
    </div>
    
    <div class="container">
        <!-- Welcome Section -->
        <div class="welcome-card">
            <h2>Welcome, <?php echo htmlspecialchars($user['full_name']); ?>! 👋</h2>
            <p style="margin-top: 10px; color: #7f8c8d;">
                You are logged in as: 
                <strong style="color: #3498db; text-transform: uppercase;"><?php echo $user['role']; ?></strong>
            </p>
            <p style="margin-top: 10px;"><?php echo date('l, F j, Y'); ?></p>
        </div>
        
        <!-- Stats Section -->
        <div class="stats-grid">
            <?php if ($user['role'] == 'doctor'): ?>
                <div class="stat-card doctor">
                    <div class="stat-icon">👥</div>
                    <div class="stat-value"><?php echo $stats['total_patients']; ?></div>
                    <div class="stat-label">Total Patients</div>
                </div>
                <div class="stat-card doctor">
                    <div class="stat-icon">📋</div>
                    <div class="stat-value"><?php echo $stats['total_prescriptions']; ?></div>
                    <div class="stat-label">Prescriptions Written</div>
                </div>
                <div class="stat-card doctor">
                    <div class="stat-icon">⏰</div>
                    <div class="stat-value"><?php echo date('h:i A'); ?></div>
                    <div class="stat-label">Current Time</div>
                </div>
            <?php elseif ($user['role'] == 'patient'): ?>
                <div class="stat-card patient">
                    <div class="stat-icon">💊</div>
                    <div class="stat-value"><?php echo $stats['active_medications']; ?></div>
                    <div class="stat-label">Active Medications</div>
                </div>
                <div class="stat-card patient">
                    <div class="stat-icon">📋</div>
                    <div class="stat-value"><?php echo $stats['total_prescriptions']; ?></div>
                    <div class="stat-label">Total Prescriptions</div>
                </div>
                <div class="stat-card patient">
                    <div class="stat-icon">👨‍⚕️</div>
                    <div class="stat-value" style="font-size: 20px;">Dr. <?php echo htmlspecialchars($stats['doctor_name']); ?></div>
                    <div class="stat-label">Your Doctor</div>
                </div>
            <?php elseif ($user['role'] == 'caregiver'): ?>
                <div class="stat-card caregiver">
                    <div class="stat-icon">👥</div>
                    <div class="stat-value"><?php echo $stats['total_patients']; ?></div>
                    <div class="stat-label">Patients Under Care</div>
                </div>
                <div class="stat-card caregiver">
                    <div class="stat-icon">💊</div>
                    <div class="stat-value"><?php echo $stats['active_medications']; ?></div>
                    <div class="stat-label">Active Medications</div>
                </div>
                <div class="stat-card caregiver">
                    <div class="stat-icon">⏰</div>
                    <div class="stat-value"><?php echo date('h:i A'); ?></div>
                    <div class="stat-label">Current Time</div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Quick Actions -->
        <h2 style="margin-bottom: 15px;">Quick Actions</h2>
        <div class="action-grid">
            <?php if ($user['role'] == 'doctor'): ?>
                <a href="add_patient.php" class="action-card">
                    <div class="action-icon">➕</div>
                    <div>Add New Patient</div>
                </a>
                <a href="prescriptions.php" class="action-card">
                    <div class="action-icon">📝</div>
                    <div>Write Prescription</div>
                </a>
                <a href="add_patient.php" class="action-card">
                    <div class="action-icon">👥</div>
                    <div>View My Patients</div>
                </a>
            <?php elseif ($user['role'] == 'patient'): ?>
                <a href="my_medications.php" class="action-card">
                    <div class="action-icon">💊</div>
                    <div>View My Medications</div>
                </a>
                <a href="my_medications.php?today=1" class="action-card">
                    <div class="action-icon">📅</div>
                    <div>Today's Schedule</div>
                </a>
                <a href="profile.php" class="action-card">
                    <div class="action-icon">👤</div>
                    <div>Update Profile</div>
                </a>
            <?php elseif ($user['role'] == 'caregiver'): ?>
                <a href="my_patients.php" class="action-card">
                    <div class="action-icon">➕</div>
                    <div>Add Patient</div>
                </a>
                <a href="prescriptions.php" class="action-card">
                    <div class="action-icon">💊</div>
                    <div>Check Medications</div>
                </a>
                <a href="my_patients.php" class="action-card">
                    <div class="action-icon">👥</div>
                    <div>My Patients</div>
                </a>
            <?php endif; ?>
            <a href="profile.php" class="action-card">
                <div class="action-icon">⚙️</div>
                <div>Settings</div>
            </a>
        </div>
        
        <!-- Quick Info -->
        <div class="quick-info">
            <h3 style="margin-bottom: 10px;">ℹ️ System Information</h3>
            <p>• You're logged in as <strong><?php echo ucfirst($user['role']); ?></strong></p>
            <p>• Member since: <?php echo date('M d, Y', strtotime($user['created_at'])); ?></p>
            <p>• Contact: <?php echo htmlspecialchars($user['email']); ?> | <?php echo htmlspecialchars($user['phone_number']); ?></p>
        </div>
    </div>
</body>
</html>