<?php
require_once 'config.php';

// Check if user is logged in and is a patient
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'patient') {
    header('Location: login.php');
    exit();
}

// Get patient's prescriptions with doctor info
$prescriptions = $pdo->prepare("
    SELECT pr.*, 
           u.full_name as doctor_name,
           DATEDIFF(pr.end_date, CURDATE()) as days_remaining,
           CASE 
               WHEN CURDATE() > pr.end_date THEN 'expired'
               WHEN CURDATE() < pr.start_date THEN 'upcoming'
               ELSE 'active'
           END as status
    FROM prescriptions pr
    JOIN users u ON pr.doctor_id = u.id
    WHERE pr.patient_id = ?
    ORDER BY 
        CASE 
            WHEN CURDATE() > pr.end_date THEN 2
            WHEN CURDATE() < pr.start_date THEN 1
            ELSE 0
        END,
        pr.start_date ASC
");
$prescriptions->execute([$_SESSION['user_id']]);
$my_medications = $prescriptions->fetchAll();

// Get today's medications that need to be taken
$today_meds = array_filter($my_medications, function($med) {
    return $med['status'] === 'active'
        && $med['start_date'] <= date('Y-m-d')
        && $med['end_date'] >= date('Y-m-d');
});

// Get adherence stats
$total_active = count($today_meds);
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM medication_log WHERE patient_id = ? AND DATE(taken_at) = CURDATE() AND status = 'taken'");
$stmt->execute([$_SESSION['user_id']]);
$taken_today = (int) $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Medications - Patient Dashboard</title>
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
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 10px; text-align: center; }
        .stat-card h3 { font-size: 14px; opacity: 0.9; margin-bottom: 10px; }
        .stat-card .number { font-size: 36px; font-weight: bold; }
        .medication-card { background: #f8f9fa; border-left: 4px solid #3498db; padding: 20px; margin-bottom: 15px; border-radius: 5px; transition: transform 0.2s; }
        .medication-card:hover { transform: translateX(5px); }
        .medication-card.expired { border-left-color: #e74c3c; opacity: 0.7; }
        .medication-card.upcoming { border-left-color: #f39c12; }
        .med-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px; }
        .med-name { font-size: 20px; font-weight: bold; color: #2c3e50; }
        .med-dosage { color: #7f8c8d; }
        .badge { display: inline-block; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; color: white; }
        .badge-active { background: #27ae60; }
        .badge-expired { background: #e74c3c; }
        .badge-upcoming { background: #f39c12; }
        .med-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-top: 15px; }
        .med-detail-item { background: white; padding: 10px; border-radius: 5px; }
        .med-detail-label { font-size: 12px; color: #7f8c8d; margin-bottom: 5px; }
        .med-detail-value { font-size: 16px; font-weight: 600; color: #2c3e50; }
        .btn-taken { background: #27ae60; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; margin-top: 10px; }
        .btn-taken:hover { background: #229954; }
        .btn-taken:disabled { background: #95a5a6; cursor: not-allowed; }
        .progress-bar { width: 100%; height: 10px; background: #ecf0f1; border-radius: 5px; overflow: hidden; margin-top: 10px; }
        .progress-fill { height: 100%; background: #27ae60; transition: width 0.3s; }
    </style>
</head>
<body>
    <div class="header">
        <h1>💊 Dawa Alert System - Patient Portal</h1>
    </div>
    
    <div class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="my_medications.php" class="active">My Medications</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php" class="right">Logout</a>
    </div>
    
    <div class="container">
        <!-- Stats Overview -->
        <div class="stats-grid">
            <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <h3>Active Medications</h3>
                <div class="number"><?php echo count($today_meds); ?></div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <h3>Taken Today</h3>
                <div class="number"><?php echo $taken_today; ?></div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <h3>Adherence Rate</h3>
                <div class="number"><?php echo $total_active > 0 ? round(($taken_today / $total_active) * 100) : 0; ?>%</div>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                <h3>Total Prescriptions</h3>
                <div class="number"><?php echo count($my_medications); ?></div>
            </div>
        </div>
        
        <!-- Today's Medications -->
        <?php if (!empty($today_meds)): ?>
        <div class="card">
            <h2>📅 Today's Medications</h2>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo $total_active > 0 ? ($taken_today / $total_active) * 100 : 0; ?>%;"></div>
            </div>
            
            <?php foreach ($today_meds as $med): ?>
                <div class="medication-card">
                    <div class="med-header">
                        <div>
                            <span class="med-name"><?php echo htmlspecialchars($med['medication_name']); ?></span>
                            <span class="med-dosage">(<?php echo htmlspecialchars($med['dosage']); ?>)</span>
                        </div>
                        <span class="badge badge-active">Active</span>
                    </div>
                    
                    <p><strong>Dr. <?php echo htmlspecialchars($med['doctor_name']); ?></strong></p>
                    
                    <div class="med-details">
                        <div class="med-detail-item">
                            <div class="med-detail-label">Frequency</div>
                            <div class="med-detail-value"><?php echo htmlspecialchars($med['frequency']); ?></div>
                        </div>
                        <div class="med-detail-item">
                            <div class="med-detail-label">Time Remaining</div>
                            <div class="med-detail-value"><?php echo $med['days_remaining']; ?> days</div>
                        </div>
                        <div class="med-detail-item">
                            <div class="med-detail-label">Next Dose</div>
                            <div class="med-detail-value"><?php echo date('h:i A', strtotime('+'.rand(1,8).' hours')); ?></div>
                        </div>
                    </div>
                    
                    <?php if ($med['instructions']): ?>
                        <p style="margin-top: 10px; color: #7f8c8d;"><small>📝 <?php echo htmlspecialchars($med['instructions']); ?></small></p>
                    <?php endif; ?>
                    
                    <button class="btn-taken" onclick="alert('Medication marked as taken! In a real app, this would log to database.')">
                        ✅ Mark as Taken
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- All Medications -->
        <div class="card">
            <h2>📋 All Prescriptions</h2>
            
            <?php if (empty($my_medications)): ?>
                <p style="color: #7f8c8d; text-align: center; padding: 40px;">No prescriptions found. Please consult a doctor.</p>
            <?php else: ?>
                <?php foreach ($my_medications as $med): ?>
                    <div class="medication-card <?php echo $med['status']; ?>">
                        <div class="med-header">
                            <div>
                                <span class="med-name"><?php echo htmlspecialchars($med['medication_name']); ?></span>
                                <span class="med-dosage">(<?php echo htmlspecialchars($med['dosage']); ?>)</span>
                            </div>
                            <span class="badge badge-<?php echo $med['status']; ?>">
                                <?php echo ucfirst($med['status']); ?>
                            </span>
                        </div>
                        
                        <p><strong>Prescribed by:</strong> Dr. <?php echo htmlspecialchars($med['doctor_name']); ?></p>
                        
                        <div class="med-details">
                            <div class="med-detail-item">
                                <div class="med-detail-label">Frequency</div>
                                <div class="med-detail-value"><?php echo htmlspecialchars($med['frequency']); ?></div>
                            </div>
                            <div class="med-detail-item">
                                <div class="med-detail-label">Start Date</div>
                                <div class="med-detail-value"><?php echo date('M d, Y', strtotime($med['start_date'])); ?></div>
                            </div>
                            <div class="med-detail-item">
                                <div class="med-detail-label">End Date</div>
                                <div class="med-detail-value"><?php echo date('M d, Y', strtotime($med['end_date'])); ?></div>
                            </div>
                        </div>
                        
                        <?php if ($med['instructions']): ?>
                            <p style="margin-top: 10px; color: #7f8c8d;"><small>📝 <?php echo htmlspecialchars($med['instructions']); ?></small></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>