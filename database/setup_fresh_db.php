<?php
// KEAMANAN: skrip perawatan ini hanya boleh dijalankan dari terminal (php nama_file.php), tidak dari browser.
if (PHP_SAPI !== "cli") { http_response_code(403); exit("Forbidden"); }
try {
    // Connect without selecting a database
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== CREATING NEW DATABASE ===\n\n";
    
    $dbname = 'statify_db_new';
    
    echo "Creating database: $dbname\n";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    echo "Switching to new database...\n";
    $pdo->exec("USE $dbname");
    
    echo "\n=== CREATING TABLES ===\n\n";
    
    // Create users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fullname VARCHAR(255) NOT NULL,
        username VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(255) NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
        gender ENUM('Laki-laki', 'Perempuan') NULL,
        institution VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "✓ Created users table\n";
    
    // Create events table
    $pdo->exec("CREATE TABLE IF NOT EXISTS events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        event_number VARCHAR(100),
        description TEXT,
        event_date DATE NOT NULL,
        start_time TIME,
        end_time TIME,
        location VARCHAR(255),
        image_path VARCHAR(255),
        status ENUM('upcoming', 'active', 'past') DEFAULT 'upcoming',
        is_completed BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "✓ Created events table\n";
    
    // Create form_fields table
    $pdo->exec("CREATE TABLE IF NOT EXISTS form_fields (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_id INT NOT NULL,
        field_label VARCHAR(255) NOT NULL,
        field_type ENUM('text', 'number', 'select', 'textarea', 'date', 'email') DEFAULT 'text',
        field_options TEXT,
        is_required BOOLEAN DEFAULT TRUE,
        order_position INT DEFAULT 0,
        form_type ENUM('attendance', 'participant') DEFAULT 'attendance',
        FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "✓ Created form_fields table\n";
    
    // Create participants table
    $pdo->exec("CREATE TABLE IF NOT EXISTS participants (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        event_id INT NOT NULL,
        certificate_code VARCHAR(100) UNIQUE,
        registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "✓ Created participants table\n";
    
    // Create participant_details table
    $pdo->exec("CREATE TABLE IF NOT EXISTS participant_details (
        id INT AUTO_INCREMENT PRIMARY KEY,
        participant_id INT NOT NULL,
        form_field_id INT NOT NULL,
        field_value TEXT,
        FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE CASCADE,
        FOREIGN KEY (form_field_id) REFERENCES form_fields(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "✓ Created participant_details table\n";
    
    // Create attendance table
    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_id INT NOT NULL,
        user_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "✓ Created attendance table\n";
    
    // Create attendance_details table
    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance_details (
        id INT AUTO_INCREMENT PRIMARY KEY,
        attendance_id INT NOT NULL,
        form_field_id INT NOT NULL,
        field_value TEXT,
        FOREIGN KEY (attendance_id) REFERENCES attendance(id) ON DELETE CASCADE,
        FOREIGN KEY (form_field_id) REFERENCES form_fields(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "✓ Created attendance_details table\n";
    
    // Insert default admin
    $initial_pw = bin2hex(random_bytes(6));   // password acak, tampil sekali saja
    $stmt_admin = $pdo->prepare("INSERT INTO users (fullname, username, email, password, role) VALUES ('Administrator', 'admin', 'admin@statify.com', ?, 'admin')");
    $stmt_admin->execute([password_hash($initial_pw, PASSWORD_BCRYPT)]);
    echo "✓ Created admin user (username: admin, password: $initial_pw)\n";
    echo "⚠️  Catat password ini lalu segera ganti lewat menu Profil Admin.\n";
    
    echo "\n=== DATABASE SETUP COMPLETE ===\n";
    echo "\n⚠️  IMPORTANT: Update config.php to use database name: $dbname\n\n";
    
    // Verify
    $stmt = $pdo->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables in database:\n";
    foreach ($tables as $table) {
        echo "  ✓ $table\n";
    }
    
    echo "\n✅ Database is ready to use!\n";
    
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
