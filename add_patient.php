<?php
require_once 'config.php';

// Check if user is logged in and is a doctor
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'doctor') {
    header('Location: login.php');
    exit();
}

$message = '';
$error = '';

// Get all patients for this doctor
$stmt = $pdo->prepare("
    SELECT p.*, u.full_name as patient_name, u.email, u.phone_number 
    FROM patients p 
    JOIN users u ON p.patient_id = u.id 
    WHERE p.doctor_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$my_patients = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        // Add new patient
        if ($_POST['action'] == 'add') {
            $patient_id = $_POST['patient_id'];
            $diagnosis = trim($_POST['diagnosis']);
            
            // Check if already assigned
            $check = $pdo->prepare("SELECT id FROM patients WHERE doctor_id = ? AND patient_id = ?");
            $check->execute([$_SESSION['user_id'], $patient_id]);
            
            if ($check->rowCount() > 0) {
                $error = 'This patient is already assigned to you';
            } else {
                $stmt = $pdo->prepare("INSERT INTO patients (doctor_id, patient_id, diagnosis) VALUES (?, ?, ?)");
                if ($stmt->execute([$_SESSION['user_id'], $patient_id, $diagnosis])) {
                    $message = 'Patient added successfully!';
                    // Refresh the page
                    header('Location: add_patient.php?success=1');
                    exit();
                }
            }
        }
        // Remove patient
        elseif ($_POST['action'] == 'remove') {
            $patient_id = $_POST['patient_id'];
            $stmt = $pdo->prepare("DELETE FROM patients WHERE doctor_id = ? AND patient_id = ?");
            if ($stmt->execute([$_SESSION['user_id'], $patient_id])) {
                $message = 'Patient removed successfully!';
                header('Location: add_patient.php?success=1');
                exit();
            }
        }
    }
}

// Get all users who are patients (not yet assigned to this doctor)
$stmt = $pdo->prepare("
    SELECT u.id, u.full_name, u.email, u.phone_number 
    FROM users u 
    WHERE u.role = 'patient' 
    AND u.id NOT IN (
        SELECT patient_id FROM patients WHERE doctor_id = ?
    )
    ORDER BY u.full_name
");
$stmt->execute([$_SESSION['user_id']]);
$available_patients = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Patients - Doctor Dashboard</title>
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
        select, textarea { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 16px; }
        select:focus, textarea:focus { outline: none; border-color: #3498db; }
        .btn { background: #3498db; color: white; padding: 12px 25px; border: none; border-radius: 8px; font-size: 16px; cursor: pointer; }
        .btn:hover { background: #2980b9; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .message { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #34495e; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #e0e0e0; }
        tr:hover { background: #f8f9fa; }
        .badge { background: #27ae60; color: white; padding: 5px 10px; border-radius: 20px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🩺 Dawa Alert System - Doctor Panel</h1>
    </div>
    
    <div class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="add_patient.php" class="active">Manage Patients</a>
        <a href="prescriptions.php">Prescriptions</a>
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
        
        <!-- Add New Patient Form -->
        <div class="card">
            <h2>➕ Add New Patient</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label>Select Patient</label>
                    <select name="patient_id" required>
                        <option value="">Choose a patient...</option>
                        <?php foreach ($available_patients as $patient): ?>
                            <option value="<?php echo $patient['id']; ?>">
                                <?php echo htmlspecialchars($patient['full_name']); ?> - 
                                <?php echo htmlspecialchars($patient['email']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Initial Diagnosis / Notes</label>
                    <textarea name="diagnosis" rows="3" placeholder="Enter initial diagnosis or notes about the patient..."></textarea>
                </div>
                
                <button type="submit" class="btn">Add Patient to My List</button>
            </form>
            
            <?php if (empty($available_patients)): ?>
                <p style="margin-top: 20px; color: #7f8c8d;">No available patients to add. All patients are already assigned.</p>
            <?php endif; ?>
        </div>
        
        <!-- My Patients List -->
        <div class="card">
            <h2>👥 My Patients (<?php echo count($my_patients); ?>)</h2>
            
            <?php if (empty($my_patients)): ?>
                <p style="color: #7f8c8d; text-align: center; padding: 40px;">You haven't added any patients yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Patient Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Diagnosis</th>
                            <th>Added On</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($my_patients as $patient): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($patient['patient_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($patient['email']); ?></td>
                                <td><?php echo htmlspecialchars($patient['phone_number']); ?></td>
                                <td><?php echo htmlspecialchars($patient['diagnosis'] ?: 'No diagnosis'); ?></td>
                                <td><?php echo date('M d, Y', strtotime($patient['created_at'])); ?></td>
                                <td>
                                    <a href="prescriptions.php?patient_id=<?php echo $patient['patient_id']; ?>" class="btn" style="padding: 5px 10px; font-size: 14px;">📋 Prescribe</a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Remove this patient from your list?');">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="patient_id" value="<?php echo $patient['patient_id']; ?>">
                                        <button type="submit" class="btn btn-danger" style="padding: 5px 10px; font-size: 14px;">❌ Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>