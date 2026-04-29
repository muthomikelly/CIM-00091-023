<?php
// Minimal request context for CLI and web
if (!isset($_SERVER['HTTP_HOST'])) {
    $_SERVER['HTTP_HOST'] = 'localhost';
    $_SERVER['SCRIPT_NAME'] = '/seed_local_medical_data.php';
    $_SERVER['HTTPS'] = 'off';
}

require_once 'config.php';

echo "<h1>Seed Local Medication Data</h1>";

// Find or create doctor
$doctorEmail = 'doctor1@test.com';
$patientEmail = 'patient1@test.com';

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$doctorEmail]);
$doctor = $stmt->fetch();

if (!$doctor) {
    echo "<p>Doctor user not found. Please create doctor1@test.com first.</p>";
    exit;
}

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$patientEmail]);
$patient = $stmt->fetch();

if (!$patient) {
    echo "<p>Patient user not found. Please create patient1@test.com first.</p>";
    exit;
}

$doctorId = $doctor['id'];
$patientId = $patient['id'];

// Assign patient to doctor if needed
$stmt = $pdo->prepare('SELECT id FROM patients WHERE doctor_id = ? AND patient_id = ?');
$stmt->execute([$doctorId, $patientId]);
$assignment = $stmt->fetch();

if (!$assignment) {
    $pdo->prepare('INSERT INTO patients (doctor_id, patient_id, diagnosis, assigned_at, created_at) VALUES (?, ?, ?, NOW(), NOW())')
        ->execute([$doctorId, $patientId, 'Test assignment']);
    echo "<p>Assigned patient to doctor.</p>";
} else {
    echo "<p>Patient is already assigned to the doctor.</p>";
}

// Create sample prescription if none exists
$stmt = $pdo->prepare('SELECT id FROM prescriptions WHERE patient_id = ? AND doctor_id = ? AND medication_name = ?');
$stmt->execute([$patientId, $doctorId, 'Amoxicillin']);
$prescription = $stmt->fetch();

if (!$prescription) {
    $startDate = date('Y-m-d');
    $endDate = date('Y-m-d', strtotime('+7 days'));
    $stmt = $pdo->prepare('INSERT INTO prescriptions (patient_id, doctor_id, medication_name, dosage, frequency, instructions, start_date, end_date, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
    $stmt->execute([$patientId, $doctorId, 'Amoxicillin', '500mg', 'Twice daily', 'Take after food', $startDate, $endDate, 'active']);
    echo "<p>Created sample prescription for Patient Test.</p>";
} else {
    echo "<p>Sample prescription already exists.</p>";
}

echo "<p><a href='dashboard.php'>Back to Dashboard</a></p>";
