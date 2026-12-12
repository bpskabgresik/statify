<?php
require_once '../config/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle Profile Update
$update_success = '';
$update_error = '';
if (isset($_POST['update_profile'])) {
    csrf_require_post();
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $institution = trim($_POST['institution'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $birth_date = trim($_POST['birth_date'] ?? '');
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $update_error = "Format email tidak valid.";
    } else {
    $sql_update = "UPDATE users SET fullname=?, email=?, gender=?, institution=?, phone_number=?, birth_date=? WHERE id=?";
    $stmt_update = $pdo->prepare($sql_update);
    if ($stmt_update->execute([$fullname, $email, $gender, $institution, $phone_number, $birth_date ?: null, $user_id])) {
        $update_success = "Profil berhasil diperbarui!";
        $_SESSION['username'] = $fullname; // Optional: update session name if needed, though session usually stores 'username' (the login id)
    } else {
        $update_error = "Gagal memperbarui profil.";
    }
    }
}

// Pagination settings
$limit = 6;
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$offset = ($page - 1) * $limit;

// Fetch User Details
$stmt_user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_user->execute([$user_id]);
$u = $stmt_user->fetch();

// Handle Search
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_param = "%$search%";

// Count Registered Events for Pagination
if ($search) {
    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM participants p 
                                 JOIN events e ON p.event_id = e.id 
                                 WHERE p.user_id = ? AND e.title LIKE ?");
    $stmt_count->execute([$user_id, $search_param]);
} else {
    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM participants WHERE user_id = ?");
    $stmt_count->execute([$user_id]);
}

$total_events = $stmt_count->fetchColumn();
$total_pages = ceil($total_events / $limit);

// Fetch Registered Events with details and LIMIT
if ($search) {
    $stmt = $pdo->prepare("SELECT p.*, e.title, e.description, e.event_date, e.is_completed, e.status, e.image_path, e.location, e.start_time 
                           FROM participants p 
                           JOIN events e ON p.event_id = e.id 
                           WHERE p.user_id = ? AND e.title LIKE ?
                           ORDER BY e.event_date DESC 
                           LIMIT $limit OFFSET $offset");
    $stmt->execute([$user_id, $search_param]);
} else {
    $stmt = $pdo->prepare("SELECT p.*, e.title, e.description, e.event_date, e.is_completed, e.status, e.image_path, e.location, e.start_time 
                           FROM participants p 
                           JOIN events e ON p.event_id = e.id 
                           WHERE p.user_id = ? 
                           ORDER BY e.event_date DESC 
                           LIMIT $limit OFFSET $offset");
    $stmt->execute([$user_id]);
}
$my_events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Pojok Statistik</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/img/logo1.png">
    <style>
        body {
            background-color: #f0f2f5;
            padding-top: 110px; /* Space for fixed header */
        }

        .profile-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .profile-header-section {
            background: linear-gradient(135deg, var(--dark-blue) 0%, #1a4a7a 100%);
            color: white;
            padding: 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }

        .profile-header-section::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255,255,255,0.05);
            border-radius: 50%;
            pointer-events: none;
        }

        .profile-info-grid {
            display: grid;
            grid-template-columns: 1fr 2fr; /* Give more space to events, less to profile info */
            gap: 20px;
            align-items: start; /* Don't stretch */
        }

        .profile-card {
            background: white;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
        }

        .info-group {
            margin-bottom: 12px;
        }

        .info-label {
            font-size: 0.75rem;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 2px;
            display: block;
        }

        .info-value {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--dark-blue);
        }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: var(--dark-blue); }
        .form-group input, .form-group select { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid #ddd; 
            border-radius: 8px;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            border-color: var(--primary-color);
            outline: none;
        }

        .events-title {
            margin: 40px 0 20px;
            font-size: 1.5rem;
            color: var(--dark-blue);
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Replicating Event List for Profile - Enhanced */
        .events-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .event-item {
            background: #ffffff;
            border-radius: 12px;
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.02), 0 1px 2px rgba(0,0,0,0.05); /* Subtle smooth shadow */
            border: 1px solid rgba(0,0,0,0.08);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .event-item:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.08); /* Lift effect */
            border-color: rgba(0,0,0,0.0);
        }
        
        /* Colored Strip on hover/active based on status (requires status class on item) */
        .event-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 5px;
            background: #ddd;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .event-item:hover::before {
            opacity: 1;
        }
        
        .event-item.status-past:hover::before { background: #2ecc71; }
        .event-item.status-active:hover::before { background: var(--primary-color); }
        .event-item.status-registered:hover::before { background: #f39c12; }

        .event-info {
            flex: 1;
            padding-right: 15px;
        }

        .event-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            align-items: stretch;
            min-width: 140px; /* Ensure a minimum width for standard buttons */
            width: fit-content; /* Shrink to content if possible, but min-width holds it */
        }
        
        .event-tag {
            font-size: 0.65rem;
            padding: 4px 10px;
            border-radius: 30px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
            margin-bottom: 4px;
        }

        .tag-registered { background: rgba(243, 156, 18, 0.15); color: #d35400; }
        .tag-completed { background: rgba(46, 204, 113, 0.15); color: #27ae60; }
        .tag-active { background: rgba(0, 86, 179, 0.15); color: #0056b3; }

        .event-title {
            font-size: 0.95rem;
            font-weight: 700;
            margin-bottom: 5px;
            line-height: 1.3;
            color: var(--dark-blue);
        }

        .event-meta {
            display: flex;
            align-items: center;
            gap: 15px;
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .event-meta span {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .event-meta svg {
            width: 16px;
            height: 16px;
            opacity: 0.7;
        }

        @media (max-width: 768px) {
            .profile-info-grid { grid-template-columns: 1fr; }
            .event-item { flex-direction: column; align-items: flex-start; gap: 20px; padding: 20px; }
            .event-actions { width: 100%; justify-content: flex-start; }
            .event-actions a, .event-actions button { flex: 1; justify-content: center; }
            .event-meta { flex-wrap: wrap; gap: 15px; }
        }

        /* Event Detail Modal */
        #eventModal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.8);
            backdrop-filter: blur(5px);
            animation: fadeIn 0.3s;
        }
        @keyframes fadeIn { from {opacity: 0;} to {opacity: 1;} }
        
        .modal-content {
            background-color: #fff;
            margin: 2% auto;
            width: 90%;
            max-width: 1000px;
            height: 90%;
            border-radius: 15px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            position: relative;
            animation: slideIn 0.3s;
        }
        @keyframes slideIn { from {transform: translateY(-50px);} to {transform: translateY(0);} }
        
        .modal-header {
            padding: 20px 30px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8f9fa;
        }
        .close-modal {
            font-size: 2rem;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
            transition: 0.2s;
        }
        .close-modal:hover { color: #333; }
        
        .modal-body {
            padding: 0;
            flex: 1;
            overflow-y: auto;
            display: flex;
            flex-direction: row;
        }
        .modal-image-container {
            width: 50%;
            background: linear-gradient(45deg, #f0f0f0 25%, transparent 25%),
                        linear-gradient(-45deg, #f0f0f0 25%, transparent 25%),
                        linear-gradient(45deg, transparent 75%, #f0f0f0 75%),
                        linear-gradient(-45deg, transparent 75%, #f0f0f0 75%);
            background-size: 20px 20px;
            background-position: 0 0, 0 10px, 10px -10px, -10px 0px;
            background-color: #fafafa;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: 20px;
        }
        .modal-image {
            max-width: 100%;
            max-height: 100%;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
            margin: auto;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            transition: transform 0.3s ease;
        }
        .modal-image:hover {
            transform: scale(1.02);
        }
        .modal-details {
            width: 50%;
            padding: 40px;
            display: flex;
            flex-direction: column;
            word-wrap: break-word;
            overflow-y: auto;
        }
        
        .modal-details::-webkit-scrollbar {
            width: 8px;
        }
        
        .modal-details::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .modal-details::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 10px;
        }
        
        .modal-details::-webkit-scrollbar-thumb:hover {
            background: var(--dark-blue);
        }
        
        .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid #eee;
            text-align: right;
            background: #fff;
        }
        
        .detail-item { margin-bottom: 15px; font-size: 1.1rem; }
        .detail-label { font-weight: bold; color: #555; display: block; margin-bottom: 5px; }
        
        #modalDesc {
            line-height: 1.8;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        
        .auto-link {
            color: var(--primary-color);
            text-decoration: underline;
            word-break: break-all;
            transition: all 0.2s ease;
            font-weight: 500;
            display: inline-block;
            margin: 2px 0;
        }
        
        .auto-link:hover {
            color: var(--dark-blue);
            background-color: rgba(0, 186, 163, 0.1);
            padding: 2px 4px;
            border-radius: 3px;
            transform: translateY(-1px);
        }
        
        @media (max-width: 768px) {
            .modal-content { width: 95%; height: 95%; margin: 2.5% auto; }
            .modal-body { flex-direction: column; }
            .modal-image-container, .modal-details { width: 100%; }
            .modal-image-container { 
                height: 300px; 
                min-height: 250px;
                padding: 15px;
            }
            .modal-details { 
                padding: 20px; 
                max-height: none;
            }
        }
        
        .info-group {
            margin-bottom: 12px;
        }

        /* Decorative Corners (from register.php) */
        .decoration {
            position: absolute; /* Changed to absolute per user request */
            width: 150px;
            height: 150px;
            border-radius: 20px;
            z-index: -1; /* Behind content */
        }
        .dec-top-left { top: 25px; left: -40px; background: #2ecc71; transform: rotate(45deg); }
        .dec-top-right { top: 25px; right: -40px; background: #3498db; transform: rotate(45deg); }
        .dec-bottom-left { bottom: -400px; left: -40px; background: #e67e22; transform: rotate(45deg); }
        .dec-bottom-right { bottom: -400px; right: -40px; background: #27ae60; transform: rotate(45deg); }
    </style>
</head>
<body>

<!-- Decorative Elements -->
<div class="decoration dec-top-left"></div>
<div class="decoration dec-top-right"></div>
<div class="decoration dec-bottom-left"></div>
<div class="decoration dec-bottom-right"></div>

<header class="fixed-header scrolled profile-header">
    <div class="logo">
        <img src="../assets/img/logo3.png" alt="Pojok Statistik" class="logo-img logo-white bps" style="height: 80px;">
        <img src="../assets/img/logo1.png" alt="BPS" class="logo-img logo-white pojok">
        <img src="../assets/img/logoStatifyMini.png" alt="Statify" class="logo-img logo-white stati" style="height:45px;">
        <img src="../assets/img/logoUmg.png" alt="UMG" class="logo-img logo-white umg" style="height:40px;">
    </div>
    <nav>
        <ul>
            <li> <a href="../index.php">Halaman Utama</a></li>
            <li><a href="../index.php#leaderboard">Peringkat</a></li>
            <li><a href="../index.php#upcoming">Event</a></li>
            <?php if (isset($_SESSION['user_id'])): ?>
                <li><a href="profile.php" class="login-btn">Profil</a></li>
                <li><a href="../auth/logout.php" class="login-btn" style="background-color: #dc3545; color: white !important;">Logout</a></li>
            <?php else: ?>
                <li><a href="../auth/login.php" class="login-btn">Login</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>

<div class="container" style="margin-top: 10px;">

    <main class="profile-container">
        <?php if ($update_success): ?>
            <div class="alert alert-success"><?php echo $update_success; ?></div>
        <?php endif; ?>
        <?php if ($update_error): ?>
            <div class="alert alert-error"><?php echo $update_error; ?></div>
        <?php endif; ?>

        <div class="profile-header-section">
            <h1 style="font-size: 2.5rem; margin-bottom: 10px;">Selamat Datang, <?php echo htmlspecialchars($u['fullname']); ?>!</h1>
            <p style="opacity: 0.9;">Kelola informasi profil dan pantau riwayat kegiatan edukasi statistik Anda di sini.</p>
        </div>

        <div class="profile-info-grid">
            <!-- Sidebar Info -->
            <div class="profile-card" style="border: 2px solid #555;">
                <div style="text-align: center; margin-bottom: 15px;">
                    <h2 style="font-size: 1.1rem; margin-bottom: 2px; color: var(--dark-blue);"><?php echo htmlspecialchars($u['fullname']); ?></h2>
                    <p style="color: #666; font-size: 0.85rem;">@<?php echo htmlspecialchars($u['username']); ?></p>
                </div>

                <div class="info-group">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?php echo htmlspecialchars($u['email'] ?? '-'); ?></span>
                </div>
                <div class="info-group">
                    <span class="info-label">Jenis Kelamin</span>
                    <span class="info-value"><?php echo htmlspecialchars($u['gender'] ?? '-'); ?></span>
                </div>
                <div class="info-group">
                    <span class="info-label">Instansi</span>
                    <span class="info-value"><?php echo htmlspecialchars($u['institution'] ?? '-'); ?></span>
                </div>
                <div class="info-group">
                    <span class="info-label">No HP / WhatsApp</span>
                    <span class="info-value"><?php echo htmlspecialchars($u['phone_number'] ?? '-'); ?></span>
                </div>
                <div class="info-group">
                    <span class="info-label">Usia</span>
                    <span class="info-value">
                        <?php 
                        if (!empty($u['birth_date'])) {
                            $birthDate = new DateTime($u['birth_date']);
                            $today = new DateTime();
                            $age = $today->diff($birthDate)->y;
                            echo $age . " Tahun";
                        } else {
                            echo '-';
                        }
                        ?>
                    </span>
                </div>
                
                <div class="info-group" style="padding-top: 10px; border-top: 1px solid #eee;">
                    <span class="info-label">Role Akun</span>
                    <span class="role-badge role-<?php echo $u['role']; ?>" style="display: inline-block; margin-top: 5px;">
                        <?php echo ucfirst($u['role']); ?>
                    </span>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 20px;">
                    <button onclick="toggleEditProfile()" id="editBtn" class="btn btn-primary" style="width: 100%;">Edit Profil</button>
                    <!-- <a href="https://wa.me/6285236313701?text=Halo%20Admin,%20saya%20ingin%20mengajukan%20permohonan%20perubahan%20role%20akun%20saya%20(Username:%20<?php echo $u['username']; ?>)." 
                       target="_blank" 
                       class="btn btn-outline" 
                       style="width: 100%; border-color: #25d366; color: #25d366; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        Ajukan Perubahan Role
                    </a> -->
                </div>
            </div>

            <!-- Edit Form (Hidden by default) -->
            <div id="editProfile" class="profile-card" style="display:none;">
                <h2 style="margin-bottom: 25px; color: var(--dark-blue);">Edit Data Diri</h2>
                <form method="POST">
    <?php echo csrf_field(); ?>
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($u['fullname']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($u['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Jenis Kelamin</label>
                        <select name="gender" required>
                            <option value="Laki-laki" <?php echo ($u['gender'] == 'Laki-laki') ? 'selected' : ''; ?>>Laki-laki</option>
                            <option value="Perempuan" <?php echo ($u['gender'] == 'Perempuan') ? 'selected' : ''; ?>>Perempuan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Asal Instansi</label>
                        <input type="text" name="institution" value="<?php echo htmlspecialchars($u['institution']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>No HP / WhatsApp</label>
                        <input type="text" name="phone_number" value="<?php echo htmlspecialchars($u['phone_number'] ?? ''); ?>" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="form-group">
                        <label>Tanggal Lahir</label>
                        <input type="date" name="birth_date" value="<?php echo htmlspecialchars($u['birth_date'] ?? ''); ?>">
                    </div>
                    <div style="display: flex; gap: 10px; margin-top: 30px;">
                        <button type="submit" name="update_profile" class="btn btn-primary" style="flex: 1;">Simpan Perubahan</button>
                        <button type="button" onclick="toggleEditProfile()" class="btn" style="background: #eee; color: #333; flex: 1;">Batal</button>
                    </div>
                </form>
            </div>

            <!-- Welcome/Stats Placeholder (Visible when not editing) -->
            <div id="welcomeStats" class="profile-card" style="max-height: 520px; display: flex; flex-direction: column;">
                <h2 style="margin-bottom: 20px; color: var(--dark-blue);">Ringkasan Kegiatan</h2>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div style="background: #e3f2fd; padding: 20px; border-radius: 12px; text-align: center;">
                        <div style="font-size: 2rem; font-weight: bold; color: #1976d2;"><?php echo count($my_events); ?></div>
                        <div style="font-size: 0.85rem; color: #1976d2; font-weight: 600;">Total Edukasi</div>
                    </div>
                    <div style="background: #e8f5e9; padding: 20px; border-radius: 12px; text-align: center;">
                        <div style="font-size: 2rem; font-weight: bold; color: #2e7d32;">
                            <?php 
                            $completed = 0;
                            foreach($my_events as $ev) if($ev['status'] == 'past') $completed++;
                            echo $completed;
                            ?>
                        </div>
                        <div style="font-size: 0.85rem; color: #2e7d32; font-weight: 600;">Sertifikat</div>
                    </div>
                    
                </div>

                <div style="padding: 15px; border: 1px dashed #ccc; border-radius: 12px; margin-top: 20px; flex: 1; display: flex; flex-direction: column; min-height: 0; overflow: hidden;">
                    <!-- <p style="font-size: 0.9rem; color: #222; font-style: italic; line-height: 1.6;">
                        "Statistik adalah bahasa yang memungkinkan kita untuk memahami dunia di sekitar kita melalui data. Teruslah belajar dan tingkatkan literasi statistik Anda!"
                    </p> -->
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h2 class="events-title" style="margin: 0; font-size: 1.1rem; gap: 0;">Riwayat Kegiatan Saya</h2>
                        <form method="GET" style="display: flex; gap: 5px;">
                            <input type="text" name="q" placeholder="Cari..." value="<?php echo htmlspecialchars($search); ?>" style="padding: 6px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.85rem; width: 150px;">
                            <button type="submit" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.85rem; border-radius: 6px;">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 14px; height: 14px;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </button>
                        </form>
                    </div>
                
                    <div class="events-list" style="overflow-y: auto; padding-right: 5px;">
                        <?php if(empty($my_events)): ?>
                            <div class="profile-card" style="width: 100%; text-align: center; padding: 50px;">
                                <?php if ($search): ?>
                                    <p style="color: #888;">Tidak ditemukan kegiatan dengan kata kunci "<strong><?php echo htmlspecialchars($search); ?></strong>".</p>
                                    <a href="profile.php" class="btn btn-outline" style="margin-top: 15px; display: inline-block;">Reset Pencarian</a>
                                <?php else: ?>
                                    <p style="color: #888;">Anda belum mengikuti kegiatan apapun.</p>
                                    <a href="../index.php#upcoming" class="btn btn-primary" style="margin-top: 15px; display: inline-block;">Cari Kegiatan</a>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <?php foreach ($my_events as $event): 
                                $statusClass = '';
                                $statusLabel = '';
                                $tagClass = '';
                                
                                if ($event['status'] === 'past') {
                                    $statusClass = 'status-past';
                                    $statusLabel = 'Selesai';
                                    $tagClass = 'tag-completed';
                                } elseif ($event['status'] === 'active') {
                                    $statusClass = 'status-active';
                                    $statusLabel = 'Berlangsung';
                                    $tagClass = 'tag-active';
                                } else {
                                    $statusClass = 'status-registered';
                                    $statusLabel = 'Terdaftar';
                                    $tagClass = 'tag-registered';
                                }
                            ?>
                            <div class="event-item <?php echo $statusClass; ?>">
                                <div class="event-info">
                                    <div style="margin-bottom: 4px;">
                                        <span class="event-tag <?php echo $tagClass; ?>"><?php echo $statusLabel; ?></span>
                                    </div>
                                    
                                    <h3 class="event-title" style="font-size: 1rem; font-weight: 600; color: var(--dark-blue);"><?php echo htmlspecialchars($event['title']); ?></h3>
                                    
                                    <div class="event-meta">
                                        <span>
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            <span style="font-size: 0.7rem; color: #666; font-weight: 600;"><?php echo date('d M Y', strtotime($event['event_date'])); ?></span>
                                        </span>
                                        <span>
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <span style="font-size: 0.7rem; color: #666; font-weight: 600;"><?php echo htmlspecialchars($event['location'] ?? 'Online'); ?></span>
                                        </span>
                                    </div>
                                </div>

                                <div class="event-actions">
                                    <button 
                                        class="btn btn-outline"
                                        data-id="<?php echo $event['event_id']; ?>"
                                        data-title="<?php echo htmlspecialchars($event['title']); ?>"
                                        data-desc="<?php echo htmlspecialchars($event['description'] ?? 'Tidak ada deskripsi'); ?>"
                                        data-date="<?php echo date('d M Y', strtotime($event['event_date'])); ?>"
                                        data-time="<?php echo date('H:i', strtotime($event['start_time'])); ?>"
                                        data-location="<?php echo htmlspecialchars($event['location'] ?? 'Online'); ?>"
                                        data-image="<?php echo $event['image_path'] ? '../'.$event['image_path'] : 'https://via.placeholder.com/300x180'; ?>"
                                        data-status="<?php echo $event['status']; ?>"
                                        onclick="openEventModal(this)"
                                        style="padding: 6px 14px; font-size: 0.85rem; border-radius: 6px; width: 100%; text-align: center;">
                                        Rincian
                                    </button>

                                    <?php if ($event['status'] === 'active' || $event['status'] === 'past'): ?>
                                        <a href="generate_cert.php?id=<?php echo $event['event_id']; ?>" class="btn btn-primary" target="_blank" style="padding: 6px 14px; font-size: 0.85rem; border-radius: 6px; width: 100%; text-align: center; display: block; background-color: var(--primary-color) !important; color: white !important;">
                                            <?php echo $event['status'] === 'past' ? ' Unduh' : ' Cetak'; ?>
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-outline" style="background:#f8f9fa; color:#aaa; border-color:#eee; cursor:not-allowed; padding: 6px 14px; font-size: 0.85rem; border-radius: 6px; text-align: center; width: 100%;" disabled>Belum Dimulai</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <a href="?p=<?php echo max(1, $page - 1); ?>" class="page-link <?php echo $page <= 1 ? 'disabled' : ''; ?>">Previous</a>
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?p=<?php echo $i; ?>" class="page-link <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                        <a href="?p=<?php echo min($total_pages, $page + 1); ?>" class="page-link <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">Next</a>
                    </div>
                    <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Moved Events Section inside Grid -->
            <div class="events-section-wrapper" style="grid-column: 1 / -1; margin-top: 20px;">
                
            </div>
        </div>
<?php /* End of profile-info-grid */ ?>
    </main>
</div>

<footer>
    <div class="footer-content">
        <div class="footer-top">
            <p class="footer-top-text">Dikelola dan dikembangkan oleh:</p>
            <div class="footer-logos">
                <img src="../assets/img/logo3.png" alt="Pojok Statistik" class="logo-img logo-white bps" style="height: 80px;">
                <img src="../assets/img/logo1.png" alt="BPS" class="logo-img logo-white pojok">
                <img src="../assets/img/logoStatifyMini.png" alt="Statify" class="logo-img logo-white stati" style="height:45px;">
                <img src="../assets/img/logoUmg.png" alt="UMG" class="logo-img logo-white umg" style="height:40px;">
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="footer-address">
                Pojok Statistik Universitas Muhammadiyah Gresik <br>
                Perpustakaan Universitas Muhammadiyah Gresik <br>
                Jl. Dr. Wahidin Sudirohusodo No.364, Dahanrejo, Kec. Kebomas, Kabupaten Gresik, Jawa Timur 61124 <br>
                <a href="https://instagram.com/pojokstatistik_umg" target="_blank">@pojokstatistik_umg</a>
            </div>
            <div class="footer-copyright">
                &copy; 2026 Statify. BPS
            </div>
        </div>
    </div>
</footer>

<!-- Event Detail Modal Structure -->
<div id="eventModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle" style="margin:0; color:var(--dark-blue);">Judul Event</h2>
            <span class="close-modal" onclick="closeEventModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div class="modal-image-container">
                <img id="modalImage" src="" alt="Event Image" class="modal-image">
            </div>
            <div class="modal-details">
                <div class="detail-item">
                    <span class="detail-label">Deskripsi:</span>
                    <p id="modalDesc" style="line-height:1.6; color:#444;">Lorem ipsum...</p>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button onclick="closeEventModal()" class="btn btn-outline" style="padding: 15px 40px; font-size: 1.1rem;">Tutup</button>
        </div>
    </div>
</div>

<script>
// Function to convert URLs in text to clickable links while preserving line breaks
function linkify(text) {
    const escapeHtml = (unsafe) => {
        return unsafe
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    };
    
    let safeText = escapeHtml(text);
    safeText = safeText.replace(/\r\n/g, '<br>').replace(/\n/g, '<br>').replace(/\r/g, '<br>');
    
    const urlPattern = /(\b(https?|ftp):\/\/[-A-Z0-9+&@#\/%?=~_|!:,.;]*[-A-Z0-9+&@#\/%=~_|])/gim;
    const wwwPattern = /(^|[^\/])(www\.[\S]+(\b|$))/gim;
    
    let linkedText = safeText.replace(urlPattern, '<a href="$1" target="_blank" rel="noopener noreferrer" class="auto-link">$1</a>');
    linkedText = linkedText.replace(wwwPattern, '$1<a href="http://$2" target="_blank" rel="noopener noreferrer" class="auto-link">$2</a>');
    
    return linkedText;
}

function openEventModal(element) {
    const modal = document.getElementById('eventModal');
    
    document.getElementById('modalTitle').innerText = element.dataset.title;
    
    const description = element.dataset.desc;
    document.getElementById('modalDesc').innerHTML = linkify(description);
    
    document.getElementById('modalImage').src = element.dataset.image;
    
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeEventModal() {
    const modal = document.getElementById('eventModal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Close on click outside
window.onclick = function(event) {
    const modal = document.getElementById('eventModal');
    if (event.target == modal) {
        closeEventModal();
    }
}

function toggleEditProfile() {
    var edit = document.getElementById('editProfile');
    var welcome = document.getElementById('welcomeStats');
    var editBtn = document.getElementById('editBtn');
    
    if (edit.style.display === 'none') {
        edit.style.display = 'block';
        welcome.style.display = 'none';
        editBtn.style.display = 'none';
    } else {
        edit.style.display = 'none';
        welcome.style.display = 'block';
        editBtn.style.display = 'block';
    }
}

// Header scroll effect
window.onscroll = function() {
    const header = document.querySelector('.fixed-header');
    if (window.pageYOffset > 50) {
        header.classList.add('scrolled');
    } else {
        header.classList.remove('scrolled');
    }
};
</script>
</body>
</html>
