<?php
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/local_db_inspect.php';
$_SERVER['HTTPS'] = 'off';
require_once 'config.php';
$tables = ['medication_log', 'prescriptions'];
foreach ($tables as $table) {
    echo "--- $table ---\n";
    $stmt = $pdo->query('DESCRIBE ' . $table);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        echo $row['Field'] . ' ' . $row['Type'] . ' ' . $row['Null'] . ' ' . $row['Key'] . ' ' . $row['Default'] . "\n";
    }
}
