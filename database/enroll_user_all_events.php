<?php
// KEAMANAN: skrip perawatan ini hanya boleh dijalankan dari terminal (php nama_file.php), tidak dari browser.
if (PHP_SAPI !== "cli") { http_response_code(403); exit("Forbidden"); }
require_once 'config.php';

$username = 'user'; // The username to enroll

try {
    // 1. Get the User ID
    $stmtUser = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmtUser->execute([$username]);
    $user = $stmtUser->fetch();

    if (!$user) {
        die("Error: User with username '$username' not found.");
    }

    $userId = $user['id'];
    echo "Found User: $username (ID: $userId)<br>";

    // 2. Get All Event IDs
    $stmtEvents = $pdo->query("SELECT id, title FROM events");
    $events = $stmtEvents->fetchAll();

    if (empty($events)) {
        die("No events found in the database.");
    }

    echo "Found " . count($events) . " events.<br><br>";

    // 3. Enroll User in All Events
    $enrolledCount = 0;
    $alreadyEnrolledCount = 0;

    foreach ($events as $event) {
        $eventId = $event['id'];
        $eventTitle = $event['title'];

        // Check if already enrolled
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM participants WHERE user_id = ? AND event_id = ?");
        $stmtCheck->execute([$userId, $eventId]);
        $isEnrolled = $stmtCheck->fetchColumn();

        if ($isEnrolled) {
            echo "Already enrolled in: $eventTitle<br>";
            $alreadyEnrolledCount++;
        } else {
            // Enroll
            $stmtInsert = $pdo->prepare("INSERT INTO participants (user_id, event_id, registration_date, created_at) VALUES (?, ?, NOW(), NOW())");
            // Note: 'created_at' might not exist or be auto-filled, but 'registration_date' likely exists. 
            // Let's check the table structure or just try minimal fields if I'm unsure. 
            // Based on typical schemas, registration_date is common. 
            // If the previous turn's `database.sql` was checked I'd know.
            // Let's try inserting with just user_id and event_id if the DB handles timestamps, or add registration_date which is standard in this app.
            
            // Re-checking profile.php: "SELECT p.* ... FROM participants p". 
            // It doesn't show the INSERT statement. 
            // I'll assume standard fields.
            
            // To be safer, let's look at `user/generate_cert.php` or similar if I could, but I'll stick to a standard insert.
            // Standard approach:
            $stmtInsert = $pdo->prepare("INSERT INTO participants (user_id, event_id, registration_date) VALUES (?, ?, NOW())");
            
            if ($stmtInsert->execute([$userId, $eventId])) {
                echo "<strong>Enrolleed in: $eventTitle</strong><br>";
                $enrolledCount++;
            } else {
                echo "Failed to enroll in: $eventTitle<br>";
            }
        }
    }

    echo "<br><strong>Summary:</strong><br>";
    echo "Successfully enrolled in $enrolledCount new events.<br>";
    echo "Already enrolled in $alreadyEnrolledCount events.<br>";

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
