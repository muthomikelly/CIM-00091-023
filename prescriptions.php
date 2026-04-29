<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';
$is_doctor = ($_SESSION['user_role'] == 'doctor');
$is_patient = ($_SESSION['user_role'] == 'patient');
$is_caregiver = ($_SESSION['user_role'] == 'caregiver');

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $is_doctor) {
    if (isset($_POST['action'])) {
        // Add prescription
        if ($_POST['action'] == 'add') {
            $patient_id = $_POST['patient_id'];
            $medication_name = trim($_POST['medication_name']);
            $dosage = trim($_POST['dosage']);
            $frequency = trim($_POST['frequency']);
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];
            $instructions = trim($_POST['instructions']);
            
            // Verify this patient belongs to this doctor
            $check = $pdo->prepare("SELECT id FROM patients WHERE doctor_id = ? AND patient_id = ?");
            $check->execute([$_SESSION['user_id'], $patient_id]);
            
            if ($check->rowCount() == 0) {
                $error = 'You can only prescribe to your own patients';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO prescriptions 
                    (patient_id, doctor_id, medication_name, dosage, frequency, start_date, end_date, instructions) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                if ($stmt->execute([$patient_id, $_SESSION['user_id'], $medication_name, $dosage, $frequency, $start_date, $end_date, $instructions])) {
                    $message = 'Prescription added successfully!';
                }
            }
        }
        // Delete prescription
        elseif ($_POST['action'] == 'delete') {
            $prescription_id = $_POST['prescription_id'];
            $stmt = $pdo->prepare("DELETE FROM prescriptions WHERE id = ? AND doctor_id = ?");
            if ($stmt->execute([$prescription_id, $_SESSION['user_id']])) {
                $message = 'Prescription deleted successfully!';
            }
        }
    }
}

// Get data based on user role
if ($is_doctor) {
    // Get doctor's patients for dropdown
    $patients = $pdo->prepare("
        SELECT p.patient_id, u.full_name 
        FROM patients p 
        JOIN users u ON p.patient_id = u.id 
        WHERE p.doctor_id = ?
        ORDER BY u.full_name
    ");
    $patients->execute([$_SESSION['user_id']]);
    $my_patients = $patients->fetchAll();
    
    // Get all prescriptions from this doctor
    $prescriptions = $pdo->prepare("
        SELECT pr.*, 
               u.full_name as patient_name,
               u2.full_name as doctor_name
        FROM prescriptions pr
        JOIN users u ON pr.patient_id = u.id
        JOIN users u2 ON pr.doctor_id = u2.id
        WHERE pr.doctor_id = ?
        ORDER BY pr.created_at DESC
    ");
    $prescriptions->execute([$_SESSION['user_id']]);
    
} elseif ($is_patient) {
    // Get patient's prescriptions
    $prescriptions = $pdo->prepare("
        SELECT pr.*, 
               u.full_name as doctor_name,
               DATEDIFF(pr.end_date, CURDATE()) as days_remaining
        FROM prescriptions pr
        JOIN users u ON pr.doctor_id = u.id
        WHERE pr.patient_id = ?
        ORDER BY pr.created_at DESC
    ");
    $prescriptions->execute([$_SESSION['user_id']]);
    
} elseif ($is_caregiver) {
    // Get caregiver's assigned patients' prescriptions
    $prescriptions = $pdo->prepare("
        SELECT pr.*, 
               u.full_name as patient_name,
               u2.full_name as doctor_name,
               u.phone_number as patient_phone
        FROM caregiver_patients cp
        JOIN prescriptions pr ON cp.patient_id = pr.patient_id
        JOIN users u ON pr.patient_id = u.id
        JOIN users u2 ON pr.doctor_id = u2.id
        WHERE cp.caregiver_id = ?
        ORDER BY pr.created_at DESC
    ");
    $prescriptions->execute([$_SESSION['user_id']]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescriptions - Dawa Alert System</title>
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
        input, select, textarea { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 16px; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #3498db; }
        .btn { background: #3498db; color: white; padding: 12px 25px; border: none; border-radius: 8px; font-size: 16px; cursor: pointer; }
        .btn:hover { background: #2980b9; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #229954; }
        .message { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #34495e; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #e0e0e0; }
        tr:hover { background: #f8f9fa; }
        .badge { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .badge-active { background: #27ae60; color: white; }
        .badge-expiring { background: #f39c12; color: white; }
        .badge-expired { background: #e74c3c; color: white; }
        .prescription-card { background: #f8f9fa; border-left: 4px solid #3498db; padding: 15px; margin-bottom: 15px; border-radius: 5px; }
        .prescription-card h4 { color: #2c3e50; margin-bottom: 10px; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>💊 Dawa Alert System - Prescriptions</h1>
    </div>
    
    <div class="nav">
        <a href="dashboard.php">Dashboard</a>
        <?php if ($is_doctor): ?>
            <a href="add_patient.php">Manage Patients</a>
            <a href="prescriptions.php" class="active">Prescriptions</a>
        <?php elseif ($is_patient): ?>
            <a href="my_medications.php">My Medications</a>
        <?php elseif ($is_caregiver): ?>
            <a href="my_patients.php">My Patients</a>
        <?php endif; ?>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="right">Logout</a>
    </div>
    
    <div class="container">
        <?php if ($message): ?>
            <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($is_doctor): ?>
            <!-- Add Prescription Form (Doctor only) -->
            <div class="card">
                <h2>➕ Add New Prescription</h2>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="grid-2">
                        <div class="form-group">
                            <label>Select Patient *</label>
                            <select name="patient_id" required>
                                <option value="">Choose a patient...</option>
                                <?php foreach ($my_patients as $patient): ?>
                                    <option value="<?php echo $patient['patient_id']; ?>">
                                        <?php echo htmlspecialchars($patient['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Medication Name *</label>
                            <input type="text" name="medication_name" required placeholder="e.g., Amoxicillin">
                        </div>
                        
                        <div class="form-group">
                            <label>Dosage *</label>
                            <input type="text" name="dosage" required placeholder="e.g., 500mg">
                        </div>
                        
                        <div class="form-group">
                            <label>Frequency *</label>
                            <input type="text" name="frequency" required placeholder="e.g., Twice daily">
                        </div>
                        
                        <div class="form-group">
                            <label>Start Date *</label>
                            <input type="date" name="start_date" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>End Date *</label>
                            <input type="date" name="end_date" required value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Special Instructions</label>
                        <textarea name="instructions" rows="3" placeholder="e.g., Take with food, avoid alcohol..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-success">Create Prescription</button>
                </form>
            </div>
        <?php endif; ?>
        
        <!-- Prescriptions List -->
        <div class="card">
            <h2>📋 
                <?php 
                if ($is_doctor) echo 'My Prescriptions';
                elseif ($is_patient) echo 'My Medications';
                else echo 'Patients\' Prescriptions';
                ?>
            </h2>
            
            <?php 
            $prescriptions_list = $prescriptions->fetchAll();
            if (empty($prescriptions_list)): 
            ?>
                <p style="color: #7f8c8d; text-align: center; padding: 40px;">No prescriptions found.</p>
            <?php else: ?>
                <?php foreach ($prescriptions_list as $prescription): ?>
                    <div class="prescription-card">
                        <div style="display: flex; justify-content: space-between; align-items: start;">
                            <div>
                                <h4><?php echo htmlspecialchars($prescription['medication_name']); ?> - <?php echo htmlspecialchars($prescription['dosage']); ?></h4>
                                <p><strong>Patient:</strong> <?php echo htmlspecialchars($prescription['patient_name'] ?? 'You'); ?></p>
                                <p><strong>Doctor:</strong> Dr. <?php echo htmlspecialchars($prescription['doctor_name']); ?></p>
                                <p><strong>Frequency:</strong> <?php echo htmlspecialchars($prescription['frequency']); ?></p>
                                <p><strong>Duration:</strong> <?php echo date('M d, Y', strtotime($prescription['start_date'])); ?> to <?php echo date('M d, Y', strtotime($prescription['end_date'])); ?></p>
                                <?php if ($prescription['instructions']): ?>
                                    <p><strong>Instructions:</strong> <?php echo htmlspecialchars($prescription['instructions']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div style="text-align: right;">
                                <?php 
                                $today = strtotime(date('Y-m-d'));
                                $end = strtotime($prescription['end_date']);
                                $start = strtotime($prescription['start_date']);
                                
                                if ($today > $end): 
                                ?>
                                    <span class="badge badge-expired">Expired</span>
                                <?php elseif ($today < $start): ?>
                                    <span class="badge" style="background: #3498db;">Upcoming</span>
                                <?php elseif (($end - $today) < 3 * 24 * 60 * 60): ?>
                                    <span class="badge badge-expiring">Expiring Soon</span>
                                <?php else: ?>
                                    <span class="badge badge-active">Active</span>
                                <?php endif; ?>
                                
                                <?php if ($is_doctor): ?>
                                    <form method="POST" style="margin-top: 10px;" onsubmit="return confirm('Delete this prescription?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="prescription_id" value="<?php echo $prescription['id']; ?>">
                                        <button type="submit" class="btn btn-danger" style="padding: 5px 10px; font-size: 14px;">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>