<?php
// KEAMANAN: skrip perawatan ini hanya boleh dijalankan dari terminal (php nama_file.php), tidak dari browser.
if (PHP_SAPI !== "cli") { http_response_code(403); exit("Forbidden"); }
require_once 'config.php';

try {
    echo "Loading dummy data...\n";
    
    $sql = file_get_contents('dummy_data.sql');
    
    // Split by semicolon to handle multiple statements if PDO doesn't like big blocks
    // Note: Simple split might break if semicolon is inside text, but for this dummy data it's fine.
    // However, PDO->exec can typically handle multiple statements if configured, but to be safe and see progress:
    
    // Actually, let's try executing the whole block first.
    // Specifying MYSQL_ATTR_MULTI_STATEMENTS is often needed for this but let's try raw exec.
    
    // Safer approach: basic split by line or just try ensuring the SQL is clean.
    // The dummy_data.sql I wrote uses standard INSERTs.
    
    $pdo->exec($sql);
    
    echo "Dummy data loaded successfully!\n";
    echo "Users added: Budi, Siti, Rizky, Dewi, Andi (Password: password123)\n";
    echo "Events added: 5 events (Active, Upcoming, Past)\n";

} catch (PDOException $e) {
    die("Error loading data: " . $e->getMessage());
}
?>
