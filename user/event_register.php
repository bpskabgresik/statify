<?php
require_once '../config/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$event_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$event_id) { header("Location: ../index.php"); exit; }

// Fetch Event Details
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event) { die("Event tidak ditemukan."); }

// Check if already registered
$stmt_check = $pdo->prepare("SELECT id FROM participants WHERE user_id = ? AND event_id = ?");
$stmt_check->execute([$_SESSION['user_id'], $event_id]);
if ($stmt_check->fetch()) {
    // Already registered, redirect to cert/details
    header("Location: generate_cert.php?id=$event_id");
    exit;
}

// Handle Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_post();
    $user_id = $_SESSION['user_id'];
    
    // Generate cert code
    $cert_code = make_cert_code();
    
    try {
        $stmt_part = $pdo->prepare("INSERT INTO participants (user_id, event_id, certificate_code) VALUES (?, ?, ?)");
        $stmt_part->execute([$user_id, $event_id, $cert_code]);
        
        // Redirect to success / generate cert page
        header("Location: generate_cert.php?id=$event_id");
        exit;
        
    } catch (Exception $e) {
        error_log('[Statify] event_register: ' . $e->getMessage());
        $error = "Terjadi kesalahan. Silakan coba lagi.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Konfirmasi Pendaftaran - <?php echo htmlspecialchars($event['title']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/img/logo1.png">
    <style>
        .form-container { max-width: 500px; margin: 80px auto; padding: 40px; border-radius: 15px; background: white; box-shadow: 0 10px 30px rgba(0,0,0,0.1); text-align: center; }
        .btn-confirm { background: var(--primary-color); color: white; padding: 12px 30px; border: none; border-radius: 30px; font-weight: bold; cursor: pointer; font-size: 1rem; width: 100%; transition: 0.3s; }
        .btn-confirm:hover { background: #004494; transform: translateY(-2px); }
        .btn-cancel { background: transparent; color: #666; border: 1px solid #ccc; padding: 10px 20px; border-radius: 30px; margin-top: 15px; cursor: pointer; display: inline-block; text-decoration: none; width: 100%; box-sizing: border-box; }
        .btn-cancel:hover { background: #f9f9f9; }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h2 style="color: var(--dark-blue); margin-bottom: 20px;">Konfirmasi Pendaftaran</h2>
            <p style="margin-bottom: 30px; color: #555; line-height: 1.6;">
                Anda akan mendaftar untuk kegiatan:<br>
                <strong style="display: block; margin-top: 10px; font-size: 1.2rem; color: var(--primary-color);"><?php echo htmlspecialchars($event['title']); ?></strong>
            </p>
            
            <?php if (isset($error)): ?>
                <div style="background:#fee; color:red; padding:10px; margin-bottom:20px; border-radius:5px;"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
    <?php echo csrf_field(); ?>
                <button type="submit" class="btn-confirm">Ya, Saya Ingin Mendaftar</button>
            </form>
            <a href="../index.php" class="btn-cancel">Batal</a>
        </div>
    </div>
</body>
</html>
