<?php
require_once 'config.php';

echo "<h1>Creating Database Tables</h1>";

$tables = [
    "DROP TABLE IF EXISTS sms_log",
    "DROP TABLE IF EXISTS caregiver_patients",
    "DROP TABLE IF EXISTS alert_log",
    "DROP TABLE IF EXISTS medication_log",
    "DROP TABLE IF EXISTS prescriptions",
    "DROP TABLE IF EXISTS patients",

    "CREATE TABLE patients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id INT NOT NULL,
        doctor_id INT NOT NULL,
        diagnosis TEXT NULL,
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    "CREATE TABLE prescriptions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id INT NOT NULL,
        doctor_id INT NOT NULL,
        medication_name VARCHAR(255) NOT NULL,
        dosage VARCHAR(100) NOT NULL,
        frequency VARCHAR(100) NOT NULL,
        instructions TEXT,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
        next_dose_time DATETIME,
        last_taken_time DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    "CREATE TABLE medication_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        prescription_id INT NOT NULL,
        patient_id INT NOT NULL,
        status ENUM('taken', 'missed', 'skipped') NOT NULL,
        taken_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    "CREATE TABLE alert_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        prescription_id INT NOT NULL,
        patient_id INT NOT NULL,
        alert_type ENUM('reminder', 'missed', 'escalation') NOT NULL,
        sent_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    "CREATE TABLE caregiver_patients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        caregiver_id INT NOT NULL,
        patient_id INT NOT NULL,
        relationship VARCHAR(100) DEFAULT NULL,
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    "CREATE TABLE sms_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        phone_number VARCHAR(20) NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )"
];

foreach ($tables as $sql) {
    try {
        $pdo->exec($sql);
        echo "<p>✅ Table created successfully</p>";
    } catch (Exception $e) {
        echo "<p>❌ Error creating table: " . $e->getMessage() . "</p>";
    }
}

echo "<p><a href='test_db.php'>Back to Test Page</a></p>";
?>