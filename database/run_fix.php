<?php
// KEAMANAN: skrip perawatan ini hanya boleh dijalankan dari terminal (php nama_file.php), tidak dari browser.
if (PHP_SAPI !== "cli") { http_response_code(403); exit("Forbidden"); }
try {
    $pdo = new PDO('mysql:host=localhost;dbname=statify_db', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Read and execute SQL file
    $sql = file_get_contents('fix_database.sql');
    
    // Split by semicolon and execute each statement
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement) && !preg_match('/^--/', $statement)) {
            try {
                $pdo->exec($statement);
                echo "✓ Executed: " . substr($statement, 0, 50) . "...\n";
            } catch (PDOException $e) {
                echo "✗ Error: " . $e->getMessage() . "\n";
                echo "  Statement: " . substr($statement, 0, 100) . "...\n";
            }
        }
    }
    
    echo "\n=== DATABASE REBUILD COMPLETE ===\n";
    echo "Verifying tables...\n\n";
    
    $stmt = $pdo->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        echo "  ✓ $table\n";
    }
    
    echo "\nVerifying users table structure...\n";
    $stmt = $pdo->query('DESCRIBE users');
    $columns = $stmt->fetchAll();
    foreach ($columns as $col) {
        echo "  ✓ {$col['Field']} ({$col['Type']})\n";
    }
    
    echo "\n✓ Database is ready!\n";
    
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
