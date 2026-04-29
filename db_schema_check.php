<?php
require_once 'config.php';

foreach (['patients', 'caregiver_patients'] as $table) {
    echo "--- $table ---\n";
    $stmt = $pdo->query('DESCRIBE ' . $table);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        echo $row['Field'] . ' ' . $row['Type'] . ' ' . $row['Null'] . ' ' . $row['Key'] . ' ' . $row['Default'] . "\n";
    }
    echo "\n";
}
