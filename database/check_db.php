<?php
// KEAMANAN: skrip perawatan ini hanya boleh dijalankan dari terminal (php nama_file.php), tidak dari browser.
if (PHP_SAPI !== "cli") { http_response_code(403); exit("Forbidden"); }
try {
    $pdo = new PDO('mysql:host=localhost;dbname=statify_db_new', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== CHECKING DATABASE STRUCTURE ===\n\n";
    
    // Check tables
    $stmt = $pdo->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables found:\n";
    foreach ($tables as $table) {
        echo "  - $table\n";
    }
    
    echo "\n=== USERS TABLE STRUCTURE ===\n";
    $stmt = $pdo->query('DESCRIBE users');
    $columns = $stmt->fetchAll();
    foreach ($columns as $col) {
        echo "  {$col['Field']} ({$col['Type']})\n";
    }
    
    echo "\n=== EVENTS TABLE STRUCTURE ===\n";
    $stmt = $pdo->query('DESCRIBE events');
    $columns = $stmt->fetchAll();
    foreach ($columns as $col) {
        echo "  {$col['Field']} ({$col['Type']})\n";
    }
    
    echo "\n=== PARTICIPANTS TABLE STRUCTURE ===\n";
    $stmt = $pdo->query('DESCRIBE participants');
    $columns = $stmt->fetchAll();
    foreach ($columns as $col) {
        echo "  {$col['Field']} ({$col['Type']})\n";
    }
    
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
