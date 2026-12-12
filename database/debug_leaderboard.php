<?php
// KEAMANAN: skrip perawatan ini hanya boleh dijalankan dari terminal (php nama_file.php), tidak dari browser.
if (PHP_SAPI !== "cli") { http_response_code(403); exit("Forbidden"); }
require_once 'config.php';

echo "<h2>Debug Leaderboard</h2>";

// Check users
echo "<h3>1. All Users (non-admin):</h3>";
$stmt = $pdo->query("SELECT id, fullname, username, role, institution FROM users WHERE role = 'user'");
$users = $stmt->fetchAll();
echo "<pre>";
print_r($users);
echo "</pre>";

// Check participants
echo "<h3>2. All Participants:</h3>";
$stmt = $pdo->query("SELECT p.*, u.fullname, u.role FROM participants p JOIN users u ON p.user_id = u.id");
$participants = $stmt->fetchAll();
echo "<pre>";
print_r($participants);
echo "</pre>";

// Check leaderboard query
echo "<h3>3. Leaderboard Query Result:</h3>";
$stmt = $pdo->query("
    SELECT u.id, u.fullname, u.institution, u.role, COUNT(p.id) as event_count
    FROM users u
    INNER JOIN participants p ON u.id = p.user_id
    WHERE u.role = 'user'
    GROUP BY u.id
    ORDER BY event_count DESC
    LIMIT 10
");
$leaderboard = $stmt->fetchAll();
echo "<pre>";
print_r($leaderboard);
echo "</pre>";
echo "<p><strong>Total participants in leaderboard: " . count($leaderboard) . "</strong></p>";

// Check if there are any participants at all
echo "<h3>4. Total Participants Count:</h3>";
$stmt = $pdo->query("SELECT COUNT(*) as total FROM participants");
$total = $stmt->fetch();
echo "<p>Total participants in database: " . $total['total'] . "</p>";

// Check user roles
echo "<h3>5. User Roles Distribution:</h3>";
$stmt = $pdo->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$roles = $stmt->fetchAll();
echo "<pre>";
print_r($roles);
echo "</pre>";
