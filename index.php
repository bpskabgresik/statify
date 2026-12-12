<?php
require_once 'config/config.php';

// Prepare Search Query
$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? 'all';

// Pagination settings
$limit_upcoming = 6;
$limit_past = 3;

$page_up = max(1, (int)($_GET['p_up'] ?? 1));
$page_past = max(1, (int)($_GET['p_past'] ?? 1));

$offset_up = ($page_up - 1) * $limit_upcoming;
$offset_past = ($page_past - 1) * $limit_past;

// Count Upcoming Events for Pagination (including active events)
$count_up_sql = "SELECT COUNT(*) FROM events WHERE status IN ('upcoming', 'active')";
if ($search) {
    $count_up_sql .= " AND (title LIKE :search OR description LIKE :search)";
}
$stmt_count_up = $pdo->prepare($count_up_sql);
if ($search) {
    $stmt_count_up->bindValue(':search', "%$search%");
}
$stmt_count_up->execute();
$total_up = $stmt_count_up->fetchColumn();
$total_pages_up = ceil($total_up / $limit_upcoming);

// Fetch Upcoming Events with LIMIT (including active events)
$sql = "SELECT * FROM events WHERE status IN ('upcoming', 'active')";
if ($search) {
    $sql .= " AND (title LIKE :search OR description LIKE :search)";
}
$sql .= " ORDER BY event_date ASC LIMIT $limit_upcoming OFFSET $offset_up";
$stmt = $pdo->prepare($sql);
if ($search) {
    $stmt->bindValue(':search', "%$search%");
}
$stmt->execute();
$upcoming_events = $stmt->fetchAll();

// Count Past Events for Pagination
$count_past_sql = "SELECT COUNT(*) FROM events WHERE status = 'past'";
$stmt_count_past = $pdo->prepare($count_past_sql);
$stmt_count_past->execute();
$total_past = $stmt_count_past->fetchColumn();
$total_pages_past = ceil($total_past / $limit_past);

// Fetch Past Events with LIMIT
$stmt_past = $pdo->query("SELECT * FROM events WHERE status = 'past' ORDER BY event_date DESC LIMIT $limit_past OFFSET $offset_past");
$past_events = $stmt_past->fetchAll();

// Check Registered Events for Logged In User
$registered_event_ids = [];
if (isset($_SESSION['user_id'])) {
    $stmt_reg = $pdo->prepare("SELECT event_id FROM participants WHERE user_id = ?");
    $stmt_reg->execute([$_SESSION['user_id']]);
    $registered_event_ids = $stmt_reg->fetchAll(PDO::FETCH_COLUMN);
}

// Fetch Top Leaderboard - Top 10 participants with most events
$stmt_leaderboard = $pdo->query("
    SELECT u.fullname, u.institution, COUNT(p.id) as event_count
    FROM users u
    INNER JOIN participants p ON u.id = p.user_id
    WHERE u.role = 'user'
    GROUP BY u.id
    ORDER BY event_count DESC
    LIMIT 10
");
$leaderboard = $stmt_leaderboard->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pojok Statistik - Landing Page</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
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
        }
        .modal-details {
            width: 50%;
            padding: 40px;
            display: flex;
            flex-direction: column;
            word-wrap: break-word;
            overflow-y: auto;
        }
        
        /* Custom scrollbar for modal details */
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
        
        /* Styling for modal description with line breaks */
        #modalDesc {
            line-height: 1.8;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        
        /* Styling for auto-generated links */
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
        
        /* Image styling for better presentation */
        .modal-image {
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            transition: transform 0.3s ease;
        }
        
        .modal-image:hover {
            transform: scale(1.02);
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




        /* Modified Event Card Dimensions per user request */
        .events-grid {
            display: flex !important;
            justify-content: start !important; /* Centering for better aesthetics with variable widths */
            gap: 30px;
            flex-wrap: wrap; /* Allow wrapping */
        }

        .event-card {
            width: max-content !important; /* Card adapts to image width strictly */
            max-width: 100%; /* Prevent overflow on small screens */
            display: flex;
            flex-direction: column;
            flex: 0 0 auto;
        }

        @media (max-width: 768px) {
            .events-grid {
                display: flex !important;
                flex-direction: column !important;
                align-items: center;
            }
            .event-card {
                width: 100% !important;
                max-width: 400px !important;
            }
            .event-image {
                min-height: auto !important;
            }
        }

        .event-image {
            min-height: 300px !important; /* Fixed height */
            height: 300px !important; 
            width: auto !important; /* Width follows image */
            padding: 10px !important; /* Keep original padding */
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .event-image img {
            height: 100% !important; /* Force height to match container */
            width: auto !important; /* Width adjusts keeping aspect ratio */
            max-width: none !important; /* Allow growing beyond container bounds if needed */
            object-fit: contain;
        }
        
        .event-content {
            padding: 10px 15px !important; /* Reduced padding */
            width: 100%;
            box-sizing: border-box; 
            /* Ensure content doesn't stretch card beyond image if possible, 
               but max-content on card helps. Text will wrap. */
            white-space: normal;
        }
        
        .event-title {
            margin-bottom: 5px !important;
        }
        
        .event-info {
            margin-bottom: 2px !important;
            line-height: 1.4;
        }
        
        .event-action {
            margin-top: 8px !important;
        }

        /* Leaderboard Styles */
        .leaderboard-section {
            background: linear-gradient(135deg, var(--dark-blue) 0%, #1a4a7a 100%);
            padding: 60px 20px;
            margin: 50px 0;
            border-radius: 15px;
            color: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .leaderboard-title {
            text-align: center;
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 40px;
            color: white;
        }

        .leaderboard-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .podium {
            display: flex;
            justify-content: center;
            align-items: flex-end;
            gap: 20px;
            margin-bottom: 40px;
            flex-wrap: wrap;
        }

        .podium-item {
            background: white;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .podium-item:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }

        .admin-btn:hover {
            color: var(--primary-color);
        }

        .podium-item.rank-1 {
            order: 1;
            width: 280px;
            background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
            color: #333;
        }

        .podium-item.rank-2 {
            order: 2;
            width: 250px;
            background: linear-gradient(135deg, #E8E8E8 0%, #C0C0C0 100%);
            color: #333;
        }

        .podium-item.rank-3 {
            order: 3;
            width: 250px;
            background: linear-gradient(135deg, #CD7F32 0%, #B8860B 100%);
            color: white;
        }

        .medal-badge {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            font-weight: bold;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }

        .rank-1 .medal-badge {
            background: linear-gradient(135deg, #FFD700, #FFA500);
            color: white;
            border: 3px solid #fff;
        }

        .rank-2 .medal-badge {
            background: linear-gradient(135deg, #E8E8E8, #C0C0C0);
            color: #666;
            border: 3px solid #fff;
        }

        .rank-3 .medal-badge {
            background: linear-gradient(135deg, #CD7F32, #8B4513);
            color: white;
            border: 3px solid #fff;
        }

        .rank-title {
            font-size: 1.1rem;
            font-weight: bold;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .participant-name {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .participant-institution {
            font-size: 0.85rem;
            opacity: 0.85;
            margin-bottom: 10px;
            font-style: italic;
        }

        .event-count {
            font-size: 1rem;
            font-weight: 600;
            padding: 6px 12px;
            background: rgba(0,0,0,0.1);
            border-radius: 15px;
            display: inline-block;
            margin-top: 8px;
        }

        .leaderboard-list {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .leaderboard-list h3 {
            color: var(--dark-blue);
            margin-bottom: 20px;
            font-size: 1.3rem;
        }

        .leaderboard-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: background 0.2s ease;
            border-radius: 8px;
        }

        .leaderboard-item:hover {
            background: #f8f9fa;
        }

        .leaderboard-item:last-child {
            border-bottom: none;
        }

        .rank-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 20px;
            flex-shrink: 0;
        }

        .participant-info {
            flex: 1;
        }

        .participant-info .name {
            font-weight: 600;
            color: var(--dark-blue);
            font-size: 1.05rem;
        }

        .participant-info .institution {
            color: #666;
            font-size: 0.85rem;
            margin-top: 3px;
        }

        .participant-count {
            font-weight: bold;
            color: var(--primary-color);
            font-size: 1.1rem;
            margin-left: 15px;
        }

        @media (max-width: 768px) {
            .podium {
                flex-direction: column;
                align-items: center;
            }

            .podium-item {
                width: 100% !important;
                max-width: 300px;
                order: initial !important;
            }

            .leaderboard-title {
                font-size: 1.5rem;
            }

            .leaderboard-section {
                padding: 40px 15px;
                margin: 30px 0;
            }
        }

        /* Text Gradient CSS */
        .text-gradient {
        color: #FFD500;
        background-image: linear-gradient(180deg, #FFD500 , #FF4D00 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        display: inline-block;
        }
    </style>
    <link rel="icon" href="assets/img/logo1.png">
</head>
<body>

<header class="fixed-header">
    <div class="logo">
        <a href="#home" style="display: flex; align-items: center; text-decoration: none;">
            <img src="assets/img/logo3.png" alt="Pojok Statistik" class="logo-img logo-white bps" style="height: 80px;">
            <img src="assets/img/logo1.png" alt="BPS" class="logo-img logo-white pojok">
            <img src="assets/img/logoStatifyMini.png" alt="Statify" class="logo-img logo-white stati" style="height:45px; margin-right: 15px;">
            <img src="assets/img/logoUmg.png" alt="UMG" class="logo-img logo-white umg" style="height:40px;">
        </a>
    </div>
    <nav>
        <ul>
            <li><a href="#home">Halaman Utama</a></li>
            <li><a href="#leaderboard">Peringkat</a></li>
            <li><a href="#upcoming">Event</a></li>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <li><a href="admin/dashboard.php">Dashboard Admin</a></li>
                <?php else: ?>
                    <li><a href="user/profile.php" class="login-btn">Profil</a></li>
                <?php endif; ?>
                <li><a href="auth/logout.php" class="login-btn" style="background-color: #dc3545; color: white !important;">Logout</a></li>
            <?php else: ?>
                <li><a href="auth/login.php" class="login-btn">Login</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>

<div class="hero-about-wrapper">
    <section class="hero" id="home">
        <div class="hero-container">
            <div class="hero-text">
                <h1><span class="statify-title text-gradient">STATIFY</span>Your Statistical Literacy Space.</h1>
                <p>STATIFY (Statistical Literacy for You) adalah platform terintegrasi hasil kolaborasi BPS Kabupaten Gresik dan Universitas Muhammadiyah Gresik untuk meningkatkan pemahaman statistik masyarakat melalui berbagai kegiatan edukatif yang profesional dan bermakna.</p>
                <a href="#about" class="btn btn-hero">SIAPA KAMI?</a>
            </div>
            <div class="hero-image">
                <img src="assets/img/hero.png" alt="STATIFY Team Illustration">
            </div>
        </div>
        <a href="https://gresikkab.bps.go.id/id" target="_blank" class="hero-floating-link">KUNJUNGI WEBSITE BPS</a>
    </section>

    <section class="about-section" id="about">
        <div class="about-container">
            <div class="about-image">
                <img src="assets/img/hero2.png" alt="About STATIFY Illustration">
            </div>
            <div class="about-text">
                <h2>Tentang Kami</h2>
                <p>STATIFY (Statistical Literacy for You) adalah sebuah platform terpadu untuk edukasi statistik, peningkatan literasi statistik, dan promosi statistik resmi yang dirancang untuk mendekatkan statistik kepada masyarakat. Melalui STATIFY, Badan Pusat Statistik (BPS) bersama Universitas Muhammadiyah Gresik menghadirkan berbagai kegiatan pembelajaran statistik, seperti seminar, webinar, dan kuliah umum, sebagai sarana peningkatan pemahaman dan pemanfaatan statistik yang akurat dan bermakna.</p>
                <p>Didukung prinsip kolaborasi, sinergi, dan kebermanfaatan, STATIFY tidak hanya menjadi media edukasi dan layanan statistik, tetapi juga wadah promosi produk statistik resmi yang menjangkau kalangan akademisi hingga masyarakat luas, dengan komitmen berkelanjutan terhadap kualitas, profesionalisme, dan penguatan literasi statistik.</p>
                <a href="#upcoming" class="btn btn-about">IKUT KEGIATAN KAMI</a>
            </div>
        </div>
        <!-- Decorative Circles -->
        <div class="about-decorations">
            <div class="decor-circle circle-1"></div>
            <div class="decor-circle circle-2"></div>
            <div class="decor-circle circle-3"></div>
        </div>
    </section>
</div>

<div class="container">

    <section id="upcoming">
        <div class="header-row" style="display:flex; justify-content:space-between; align-items:flex-end; padding-top: 20px;">
            <h2 class="section-title">Edukasi yang akan datang</h2>
            
            <!-- <div class="search-section">
                <form class="search-form" method="GET" action="index.php">
                    <select name="filter">
                        <option value="all">Nasional</option>
                        <option value="local">Lokal</option>
                    </select>
                    <input type="text" name="search" placeholder="Pencarian..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit">Cari</button>
                </form>
            </div> -->
        </div>

        <div class="events-grid">
            <?php if (empty($upcoming_events)): ?>
                <p>Belum ada kegiatan yang akan datang.</p>
            <?php else: ?>
                <?php foreach ($upcoming_events as $event): ?>
                <div class="event-card">
                    <div class="event-image">
                        <img src="<?php echo $event['image_path'] ? e($event['image_path']) : 'https://via.placeholder.com/300x180'; ?>" alt="<?php echo htmlspecialchars($event['title']); ?>">
                    </div>
                    <div class="event-content">
                        <div class="event-tag" style="background-color: <?php echo $event['status'] === 'active' ? 'var(--primary-color)' : '#f39c12'; ?>"><?php echo $event['status'] === 'active' ? 'Sedang Berlangsung' : 'Mendatang'; ?></div>
                        <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                        <p class="event-info">📅 <?php echo date('d M Y', strtotime($event['event_date'])); ?></p>
                        <p class="event-info">⏰ <?php echo date('H:i', strtotime($event['start_time'])); ?> WIB</p>
                        <p class="event-info">📍 <?php echo htmlspecialchars($event['location']); ?></p>
                        
                        <div class="event-action">
                            <button 
                                class="btn btn-outline"
                                data-id="<?php echo $event['id']; ?>"
                                data-title="<?php echo htmlspecialchars($event['title']); ?>"
                                data-desc="<?php echo htmlspecialchars($event['description']); ?>"
                                data-date="<?php echo date('d M Y', strtotime($event['event_date'])); ?>"
                                data-time="<?php echo date('H:i', strtotime($event['start_time'])); ?>"
                                data-location="<?php echo htmlspecialchars($event['location']); ?>"
                                data-image="<?php echo $event['image_path'] ? e($event['image_path']) : 'https://via.placeholder.com/300x180'; ?>"
                                data-status="<?php echo $event['status']; ?>"
                                data-is-registered="<?php echo in_array($event['id'], $registered_event_ids) ? '1' : '0'; ?>"
                                onclick="openEventModal(this)">
                                Rincian Edukasi
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($total_pages_up > 1): ?>
        <div class="pagination">
            <a href="?p_up=<?php echo max(1, $page_up - 1); ?>&p_past=<?php echo $page_past; ?>&search=<?php echo urlencode($search); ?>&filter=<?php echo urlencode($filter); ?>#upcoming" class="page-link <?php echo $page_up <= 1 ? 'disabled' : ''; ?>">Previous</a>
            <?php for ($i = 1; $i <= $total_pages_up; $i++): ?>
                <a href="?p_up=<?php echo $i; ?>&p_past=<?php echo $page_past; ?>&search=<?php echo urlencode($search); ?>&filter=<?php echo urlencode($filter); ?>#upcoming" class="page-link <?php echo $i == $page_up ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
            <a href="?p_up=<?php echo min($total_pages_up, $page_up + 1); ?>&p_past=<?php echo $page_past; ?>&search=<?php echo urlencode($search); ?>&filter=<?php echo urlencode($filter); ?>#upcoming" class="page-link <?php echo $page_up >= $total_pages_up ? 'disabled' : ''; ?>">Next</a>
        </div>
        <?php endif; ?>
    </section>

    <section id="past">
        <h2 class="section-title">Edukasi Sebelumnya</h2>
        <div class="events-grid">
             <?php foreach ($past_events as $event): ?>
                <div class="event-card">
                    <div class="event-image">
                         <img src="<?php echo $event['image_path'] ? e($event['image_path']) : 'https://via.placeholder.com/300x180'; ?>" alt="<?php echo htmlspecialchars($event['title']); ?>">
                    </div>
                    <div class="event-content">
                        <div class="event-tag" style="background-color:#95a5a6;">Selesai</div>
                        <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                        <p class="event-info">📅 <?php echo date('d M Y', strtotime($event['event_date'])); ?></p>
                         <div class="event-action">
                            <button 
                                class="btn btn-outline" 
                                data-id="<?php echo $event['id']; ?>"
                                data-title="<?php echo htmlspecialchars($event['title']); ?>"
                                data-desc="<?php echo htmlspecialchars($event['description']); ?>"
                                data-date="<?php echo date('d M Y', strtotime($event['event_date'])); ?>"
                                data-time="<?php echo date('H:i', strtotime($event['start_time'])); ?>"
                                data-location="<?php echo htmlspecialchars($event['location']); ?>"
                                data-image="<?php echo $event['image_path'] ? e($event['image_path']) : 'https://via.placeholder.com/300x180'; ?>"
                                data-status="past"
                                data-is-registered="<?php echo in_array($event['id'], $registered_event_ids) ? '1' : '0'; ?>"
                                onclick="openEventModal(this)">
                                Rincian / Sertifikat
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($total_pages_past > 1): ?>
        <div class="pagination">
            <a href="?p_up=<?php echo $page_up; ?>&p_past=<?php echo max(1, $page_past - 1); ?>&search=<?php echo urlencode($search); ?>&filter=<?php echo urlencode($filter); ?>#past" class="page-link <?php echo $page_past <= 1 ? 'disabled' : ''; ?>">Previous</a>
            <?php for ($i = 1; $i <= $total_pages_past; $i++): ?>
                <a href="?p_up=<?php echo $page_up; ?>&p_past=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&filter=<?php echo urlencode($filter); ?>#past" class="page-link <?php echo $i == $page_past ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
            <a href="?p_up=<?php echo $page_up; ?>&p_past=<?php echo min($total_pages_past, $page_past + 1); ?>&search=<?php echo urlencode($search); ?>&filter=<?php echo urlencode($filter); ?>#past" class="page-link <?php echo $page_past >= $total_pages_past ? 'disabled' : ''; ?>">Next</a>
        </div>
        <?php endif; ?>
    </section>

    <!-- Leaderboard Section -->
    <section class="leaderboard-section" id="leaderboard">
        <div class="leaderboard-container">
            <h2 class="leaderboard-title">🏆 Ranking Partisipan 🏆</h2>
            
            <?php if (count($leaderboard) >= 3): ?>
            <!-- Podium for Top 3 -->
            <div class="podium">
                <!-- Rank 1 - Gold -->
                <div class="podium-item rank-1">
                    <div class="medal-badge">🥇</div>
                    <div class="rank-title">Gold</div>
                    <div class="participant-name"><?php echo htmlspecialchars($leaderboard[0]['fullname']); ?></div>
                    <div class="participant-institution"><?php echo htmlspecialchars($leaderboard[0]['institution'] ?? 'Instansi tidak tercatat'); ?></div>
                    <div class="event-count">📊 <?php echo $leaderboard[0]['event_count']; ?> Event</div>
                </div>


                <!-- Rank 2 - Silver -->
                <div class="podium-item rank-2">
                    <div class="medal-badge">🥈</div>
                    <div class="rank-title">Silver</div>
                    <div class="participant-name"><?php echo htmlspecialchars($leaderboard[1]['fullname']); ?></div>
                    <div class="participant-institution"><?php echo htmlspecialchars($leaderboard[1]['institution'] ?? 'Instansi tidak tercatat'); ?></div>
                    <div class="event-count">📊 <?php echo $leaderboard[1]['event_count']; ?> Event</div>
                </div>


                <!-- Rank 3 - Bronze -->
                <div class="podium-item rank-3">
                    <div class="medal-badge">🥉</div>
                    <div class="rank-title">Bronze</div>
                    <div class="participant-name"><?php echo htmlspecialchars($leaderboard[2]['fullname']); ?></div>
                    <div class="participant-institution"><?php echo htmlspecialchars($leaderboard[2]['institution'] ?? 'Instansi tidak tercatat'); ?></div>
                    <div class="event-count">📊 <?php echo $leaderboard[2]['event_count']; ?> Event</div>
                </div>
            </div>

            <!-- Leaderboard List for Rank 4-10 -->
            <?php if (count($leaderboard) > 3): ?>
            <div class="leaderboard-list">
                <h3>🎖️ Peringkat 4 - 10</h3>
                <?php for ($i = 3; $i < count($leaderboard); $i++): ?>
                <div class="leaderboard-item">
                    <div class="rank-number"><?php echo $i + 1; ?></div>
                    <div class="participant-info">
                        <div class="name"><?php echo htmlspecialchars($leaderboard[$i]['fullname']); ?></div>
                        <div class="institution"><?php echo htmlspecialchars($leaderboard[$i]['institution'] ?? 'Instansi tidak tercatat'); ?></div>
                    </div>
                    <div class="participant-count"><?php echo $leaderboard[$i]['event_count']; ?> Event</div>
                </div>
                <?php endfor; ?>
            </div>
            <?php endif; ?>

            <?php elseif (count($leaderboard) > 0 && count($leaderboard) < 3): ?>
            <!-- Show list format when less than 3 participants -->
            <div class="leaderboard-list">
                <h3>🏅 Top Partisipan</h3>
                <?php 
                $medals = ['🥇', '🥈', '🥉'];
                $titles = ['Gold', 'Silver', 'Bronze'];
                for ($i = 0; $i < count($leaderboard); $i++): 
                ?>
                <div class="leaderboard-item" style="background: <?php echo $i == 0 ? 'linear-gradient(135deg, #FFD700 0%, #FFA500 20%)' : ($i == 1 ? 'linear-gradient(135deg, #C0C0C0 0%, #A8A8A8 20%)' : 'linear-gradient(135deg, #CD7F32 0%, #B8860B 20%)'); ?>; border-radius: 10px; margin-bottom: 15px;">
                    <div class="rank-number" style="background: white; color: var(--dark-blue); font-size: 1.5rem;"><?php echo $medals[$i]; ?></div>
                    <div class="participant-info">
                        <div class="name" style="font-size: 1.3rem; font-weight: bold;"><?php echo htmlspecialchars($leaderboard[$i]['fullname']); ?> <span style="font-size: 0.9rem; opacity: 0.8;">(<?php echo $titles[$i]; ?>)</span></div>
                        <div class="institution" style="opacity: 0.9;"><?php echo htmlspecialchars($leaderboard[$i]['institution'] ?? 'Instansi tidak tercatat'); ?></div>
                    </div>
                    <div class="participant-count" style="font-size: 1.4rem; font-weight: bold;"><?php echo $leaderboard[$i]['event_count']; ?> Event</div>
                </div>
                <?php endfor; ?>
            </div>

            <?php else: ?>
            <div class="leaderboard-list">
                <p style="text-align: center; color: #777; font-size: 1.2rem;">Belum ada data partisipan. Jadilah yang pertama mengikuti event!</p>
            </div>
            <?php endif; ?>
        </div>
    </section>

</div>

<footer>
    <div class="footer-content">
        <div class="footer-top">
            <p class="footer-top-text">Dikelola dan dikembangkan oleh:</p>
            <div class="footer-logos">
                <img src="assets/img/logo3.png" alt="Pojok Statistik" class="logo-img logo-white bps" style="height: 80px;">
                <img src="assets/img/logo1.png" alt="BPS" class="logo-img logo-white pojok">
                <img src="assets/img/logoStatifyMini.png" alt="Statify" class="logo-img logo-white stati" style="height:45px; margin-right: 15px;">
                <img src="assets/img/logoUmg.png" alt="UMG" class="logo-img logo-white umg" style="height:40px;">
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
            <a id="modalActionBtn" href="#" class="btn btn-primary" style="padding: 15px 40px; font-size: 1.2rem;">Daftar Sekarang</a>
        </div>
    </div>
</div>

<script>
    // Function to convert URLs in text to clickable links while preserving line breaks
    function linkify(text) {
        // First, escape HTML to prevent XSS
        const escapeHtml = (unsafe) => {
            return unsafe
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        };
        
        // Escape the text first
        let safeText = escapeHtml(text);
        
        // Convert line breaks to <br> tags
        // Handle both \r\n (Windows) and \n (Unix/Mac)
        safeText = safeText.replace(/\r\n/g, '<br>').replace(/\n/g, '<br>').replace(/\r/g, '<br>');
        
        // Regular expression to match URLs
        const urlPattern = /(\b(https?|ftp):\/\/[-A-Z0-9+&@#\/%?=~_|!:,.;]*[-A-Z0-9+&@#\/%=~_|])/gim;
        const wwwPattern = /(^|[^\/])(www\.[\S]+(\b|$))/gim;
        
        // Replace URLs with anchor tags
        let linkedText = safeText.replace(urlPattern, '<a href="$1" target="_blank" rel="noopener noreferrer" class="auto-link">$1</a>');
        
        // Replace www. URLs (add http://)
        linkedText = linkedText.replace(wwwPattern, '$1<a href="http://$2" target="_blank" rel="noopener noreferrer" class="auto-link">$2</a>');
        
        return linkedText;
    }

    function openEventModal(element) {
        const modal = document.getElementById('eventModal');
        
        // Populate Data
        document.getElementById('modalTitle').innerText = element.dataset.title;
        
        // Convert description URLs to links
        const description = element.dataset.desc;
        document.getElementById('modalDesc').innerHTML = linkify(description);
        
        document.getElementById('modalImage').src = element.dataset.image;

        // Configure Button
        const btn = document.getElementById('modalActionBtn');
        const status = element.dataset.status;
        const isCompleted = element.dataset.isCompleted == 1; // Check completion
        const id = element.dataset.id;
        const loggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

        const isRegistered = element.dataset.isRegistered == '1';

        // Reset Button
        btn.onclick = null; // Clear previous handlers
        btn.removeAttribute('href'); // Clear href
        btn.style = ''; // Clear inline styles
        btn.className = 'btn'; // Reset class

        if (status === 'upcoming') {
            // Case 1: Upcoming - No Attendance Filling
            btn.innerText = 'Daftar Hadir Belum Dibuka';
            btn.href = '#';
            btn.className = 'btn btn-outline';
            btn.style.backgroundColor = '#fff3cd'; 
            btn.style.color = '#856404';
            btn.style.borderColor = '#ffeeba';
            btn.onclick = function(e) { 
                e.preventDefault(); 
                alert('Event belum dimulai, daftar hadir belum dibuka.'); 
            };

        } else if (status === 'active') {
            // Case 2: Active (Sedang Berlangsung) - Can Fill Attendance & Get Cert
            btn.innerText = 'Isi Daftar Hadir & Cetak Sertifikat';
            // Logic: Go to Attendance first. If registered, smart claim handles it.
            btn.href = 'user/attendance.php?id=' + id;
            btn.className = 'btn btn-primary';
            btn.style.backgroundColor = 'var(--primary-color)';
            btn.style.color = 'white';

        } else if (status === 'past') {
            // Case 3: Past (Selesai) - No More Attendance/Cert
            // UNLESS they are ALREADY registered/participated? 
            // The prompt says: "telah selesai berarti user sudah tidak bisa lagi mengisi daftar hadir dan mencetak sertif"
            // This is strict. But if they ARE registered, usually they should be able to print? 
            // "Active" says "mencetak sertif". "Past" says "TIDAK bisa mencetak sertif".
            // I will implement strictly.
            
            btn.innerText = 'Event Telah Selesai';
            btn.href = '#';
            btn.className = 'btn btn-outline';
            btn.style.backgroundColor = '#e2e3e5';
            btn.style.color = '#383d41';
            btn.style.borderColor = '#d6d8db';
            btn.style.cursor = 'not-allowed';
            btn.onclick = function(e) { 
                e.preventDefault(); 
                alert('Event telah selesai. Tidak bisa mengisi daftar hadir atau mencetak sertifikat.'); 
            };
        } else {
             // Fallback
             btn.innerText = 'Lihat Detail';
        }

        modal.style.display = 'block';
        document.body.style.overflow = 'hidden'; // Prevent background scrolling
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
