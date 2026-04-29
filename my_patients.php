<?php
require_once 'config.php';

// Check if user is logged in and is a caregiver
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'caregiver') {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Get caregiver's assigned patients
$patients = $pdo->prepare("
    SELECT cp.*, 
           u.full_name, 
           u.email, 
           u.phone_number,
           (SELECT COUNT(*) FROM prescriptions WHERE patient_id = cp.patient_id) as total_prescriptions,
           (SELECT COUNT(*) FROM prescriptions WHERE patient_id = cp.patient_id AND end_date >= CURDATE()) as active_prescriptions
    FROM caregiver_patients cp
    JOIN users u ON cp.patient_id = u.id
    WHERE cp.caregiver_id = ?
    ORDER BY u.full_name
");
$patients->execute([$_SESSION['user_id']]);
$my_patients = $patients->fetchAll();

// Get all patients not assigned to this caregiver
$available = $pdo->prepare("
    SELECT u.id, u.full_name, u.email, u.phone_number 
    FROM users u 
    WHERE u.role = 'patient' 
    AND u.id NOT IN (
        SELECT patient_id FROM caregiver_patients WHERE caregiver_id = ?
    )
    ORDER BY u.full_name
");
$available->execute([$_SESSION['user_id']]);
$available_patients = $available->fetchAll();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        // Add patient
        if ($_POST['action'] == 'add') {
            $patient_id = $_POST['patient_id'];
            $relationship = trim($_POST['relationship']);
            
            $stmt = $pdo->prepare("INSERT INTO caregiver_patients (caregiver_id, patient_id, relationship) VALUES (?, ?, ?)");
            if ($stmt->execute([$_SESSION['user_id'], $patient_id, $relationship])) {
                $message = 'Patient added successfully!';
                header('Location: my_patients.php?success=1');
                exit();
            }
        }
        // Remove patient
        elseif ($_POST['action'] == 'remove') {
            $patient_id = $_POST['patient_id'];
            $stmt = $pdo->prepare("DELETE FROM caregiver_patients WHERE caregiver_id = ? AND patient_id = ?");
            if ($stmt->execute([$_SESSION['user_id'], $patient_id])) {
                $message = 'Patient removed successfully!';
                header('Location: my_patients.php?success=1');
                exit();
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
    <title>My Patients - Caregiver Dashboard</title>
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
        .card { background: white; border-radius: 10px; padding: 25px; margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #2c3e50; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #34495e; }
        select, input { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 16px; }
        select:focus, input:focus { outline: none; border-color: #3498db; }
        .btn { background: #3498db; color: white; padding: 12px 25px; border: none; border-radius: 8px; font-size: 16px; cursor: pointer; }
        .btn:hover { background: #2980b9; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #229954; }
        .message { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .patient-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .patient-card { background: #f8f9fa; border-radius: 10px; padding: 20px; border-left: 4px solid #3498db; }
        .patient-name { font-size: 18px; font-weight: bold; color: #2c3e50; margin-bottom: 10px; }
        .patient-detail { margin: 8px 0; color: #7f8c8d; }
        .patient-detail i { margin-right: 10px; }
        .badge { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .badge-active { background: #27ae60; color: white; }
        .badge-total { background: #3498db; color: white; }
        .stats { display: flex; gap: 10px; margin: 15px 0; }
        .stat { flex: 1; text-align: center; background: white; padding: 10px; border-radius: 5px; }
        .stat-label { font-size: 12px; color: #7f8c8d; }
        .stat-value { font-size: 20px; font-weight: bold; color: #2c3e50; }
    </style>
</head>
<body>
    <div class="header">
        <h1>👨‍👩‍👧 Dawa Alert System - Caregiver Portal</h1>
    </div>
    
    <div class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="my_patients.php" class="active">My Patients</a>
        <a href="prescriptions.php">View Prescriptions</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="right">Logout</a>
    </div>
    
    <div class="container">
        <?php if (isset($_GET['success'])): ?>
            <div class="message success">Operation completed successfully!</div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Add Patient Form -->
        <?php if (!empty($available_patients)): ?>
        <div class="card">
            <h2>➕ Add Patient to Monitor</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label>Select Patient</label>
                    <select name="patient_id" required>
                        <option value="">Choose a patient...</option>
                        <?php foreach ($available_patients as $patient): ?>
                            <option value="<?php echo $patient['id']; ?>">
                                <?php echo htmlspecialchars($patient['full_name']); ?> - 
                                <?php echo htmlspecialchars($patient['phone_number']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Your Relationship to Patient</label>
                    <input type="text" name="relationship" required placeholder="e.g., Family member, Professional caregiver">
                </div>
                
                <button type="submit" class="btn btn-success">Add Patient</button>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- My Patients List -->
        <div class="card">
            <h2>👥 Patients I Care For (<?php echo count($my_patients); ?>)</h2>
            
            <?php if (empty($my_patients)): ?>
                <p style="color: #7f8c8d; text-align: center; padding: 40px;">
                    You are not monitoring any patients yet.<br>
                    Add patients above to start tracking their medications.
                </p>
            <?php else: ?>
                <div class="patient-grid">
                    <?php foreach ($my_patients as $patient): ?>
                        <div class="patient-card">
                            <div style="display: flex; justify-content: space-between; align-items: start;">
                                <span class="patient-name"><?php echo htmlspecialchars($patient['full_name']); ?></span>
                                <form method="POST" onsubmit="return confirm('Remove this patient from your care?');">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="patient_id" value="<?php echo $patient['patient_id']; ?>">
                                    <button type="submit" class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;">✕</button>
                                </form>
                            </div>
                            
                            <div class="patient-detail">
                                <i>📧</i> <?php echo htmlspecialchars($patient['email']); ?>
                            </div>
                            <div class="patient-detail">
                                <i>📱</i> <?php echo htmlspecialchars($patient['phone_number']); ?>
                            </div>
                            <div class="patient-detail">
                                <i>🤝</i> Relationship: <?php echo htmlspecialchars($patient['relationship']); ?>
                            </div>
                            
                            <div class="stats">
                                <div class="stat">
                                    <div class="stat-label">Active</div>
                                    <div class="stat-value"><?php echo $patient['active_prescriptions']; ?></div>
                                </div>
                                <div class="stat">
                                    <div class="stat-label">Total</div>
                                    <div class="stat-value"><?php echo $patient['total_prescriptions']; ?></div>
                                </div>
                            </div>
                            
                            <a href="prescriptions.php?view=patient&id=<?php echo $patient['patient_id']; ?>" 
                               class="btn" style="display: block; text-align: center; padding: 10px; font-size: 14px;">
                                View Medications
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>