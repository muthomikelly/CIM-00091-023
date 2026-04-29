<?php
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/db_med_check.php';
$_SERVER['HTTPS'] = 'off';
require_once 'config.php';

echo "--- doctors ---\n";
$stmt = $pdo->query("SELECT id, full_name, email FROM users WHERE role = 'doctor'");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo "{$row['id']} | {$row['full_name']} | {$row['email']}\n";
}

echo "--- patients ---\n";
$stmt = $pdo->query("SELECT id, full_name, email FROM users WHERE role = 'patient'");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo "{$row['id']} | {$row['full_name']} | {$row['email']}\n";
}

echo "--- doctor assignments ---\n";
$stmt = $pdo->query("SELECT p.id, p.doctor_id, p.patient_id, p.diagnosis, u1.full_name as doctor_name, u2.full_name as patient_name FROM patients p JOIN users u1 ON p.doctor_id = u1.id JOIN users u2 ON p.patient_id = u2.id");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo "{$row['id']} | Dr: {$row['doctor_name']} | Patient: {$row['patient_name']} | diagnosis: {$row['diagnosis']}\n";
}

echo "--- prescriptions ---\n";
$stmt = $pdo->query("SELECT pr.id, pr.patient_id, pr.doctor_id, pr.medication_name, pr.dosage, pr.start_date, pr.end_date, u1.full_name as patient_name, u2.full_name as doctor_name FROM prescriptions pr JOIN users u1 ON pr.patient_id = u1.id JOIN users u2 ON pr.doctor_id = u2.id");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo "{$row['id']} | Patient: {$row['patient_name']} | Doctor: {$row['doctor_name']} | {$row['medication_name']} {$row['dosage']} | {$row['start_date']} to {$row['end_date']}\n";
}
