<?php
// Provide minimal request context for config.php when running via CLI
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/db_schema_fix.php';
$_SERVER['HTTPS'] = 'off';

require_once 'config.php';

$queries = [
    "ALTER TABLE patients ADD COLUMN IF NOT EXISTS diagnosis TEXT NULL",
    "ALTER TABLE patients ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
    "ALTER TABLE caregiver_patients ADD COLUMN IF NOT EXISTS relationship VARCHAR(100) DEFAULT NULL",
    "ALTER TABLE caregiver_patients ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
];

foreach ($queries as $sql) {
    try {
        $pdo->exec($sql);
        echo "SUCCESS: $sql\n";
    } catch (Exception $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
    }
}
