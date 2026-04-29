<?php
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/db_user_check.php';
$_SERVER['HTTPS'] = 'off';
require_once 'config.php';

$stmt = $pdo->prepare('SELECT id, email, role, password_hash FROM users WHERE email IN (?, ?)');
$stmt->execute(['doctor1@test.com', 'patient1@test.com']);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $row) {
    echo $row['id'] . ' | ' . $row['email'] . ' | ' . $row['role'] . "\n";
}
