<?php
// KEAMANAN: skrip perawatan ini hanya boleh dijalankan dari terminal (php nama_file.php), tidak dari browser.
if (PHP_SAPI !== "cli") { http_response_code(403); exit("Forbidden"); }
require_once 'config.php';

try {
    echo "Checking 'users' table structure for extra columns...\n";
    
    // Check for phone_number
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'phone_number'");
    if (!$stmt->fetch()) {
        echo "Column 'phone_number' is MISSING. Adding it now...\n";
        $pdo->exec("ALTER TABLE users ADD COLUMN phone_number VARCHAR(20) NULL AFTER institution");
        echo "Column 'phone_number' added successfully.\n";
    }

    // Check for birth_date
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'birth_date'");
    if (!$stmt->fetch()) {
        echo "Column 'birth_date' is MISSING. Adding it now...\n";
        $pdo->exec("ALTER TABLE users ADD COLUMN birth_date DATE NULL AFTER phone_number");
        echo "Column 'birth_date' added successfully.\n";
    }

    echo "Table users repaired.";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
