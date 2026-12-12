<?php
require_once '../config/config.php';

// Auth Check
require_admin();

// Fetch Quick Stats
$count_events = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$count_participants = $pdo->query("SELECT COUNT(*) FROM participants")->fetchColumn();
$count_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$count_certificates = $pdo->query("SELECT COUNT(*) FROM participants WHERE certificate_code IS NOT NULL")->fetchColumn();

// Get filter parameters
$filter_month = $_GET['month'] ?? '';
$filter_year = $_GET['year'] ?? '';
$filter_status = $_GET['status'] ?? '';

// Build query for Recent Events with filters
$query = "SELECT * FROM events WHERE 1=1";
$params = [];

if ($filter_month && $filter_year) {
    $query .= " AND MONTH(event_date) = ? AND YEAR(event_date) = ?";
    $params[] = $filter_month;
    $params[] = $filter_year;
} elseif ($filter_year) {
    $query .= " AND YEAR(event_date) = ?";
    $params[] = $filter_year;
}

if ($filter_status) {
    $query .= " AND status = ?";
    $params[] = $filter_status;
}

$query .= " ORDER BY created_at DESC LIMIT 10";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$recent_events = $stmt->fetchAll();

// Fetch Event Status Counts for Chart
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM events GROUP BY status");
$status_counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Prepare Chart Data
$upcoming = $status_counts['upcoming'] ?? 0;
$active = $status_counts['active'] ?? 0;
$past = $status_counts['past'] ?? 0;
$total_charted = $upcoming + $active + $past;

if ($total_charted > 0) {
    $p_upcoming = ($upcoming / $total_charted) * 100;
    $p_active = ($active / $total_charted) * 100;
    $p_past = ($past / $total_charted) * 100;
    
    // Conic gradient stops
    $stop1 = $p_active; // Green (Active)
    $stop2 = $stop1 + $p_upcoming; // Yellow (Upcoming)
    // Remainder is Red (Past)
} else {
    $stop1 = 0;
    $stop2 = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Pojok Statistik</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/img/logo1.png">
    <style>
        /* Chart specific adjustment with new palette */
        .donut-chart {
            background: conic-gradient(
                #28A745 0% <?php echo $stop1; ?>%, 
                #FF8C00 <?php echo $stop1; ?>% <?php echo $stop2; ?>%, 
                #6c757d <?php echo $stop2; ?>% 100%
            );
        }

        .legend-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-width: 180px;
            font-size: 0.9rem;
            color: #444;
            padding: 5px 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        
        .legend-color {
            width: 12px;
            height: 12px;
            border-radius: 3px;
            margin-right: 10px;
        }

        .count-badge {
            background: #f0f2f5;
            padding: 2px 8px;
            border-radius: 12px;
            font-weight: 600;
            color: var(--dark-blue);
            font-size: 0.8rem;
        }
    </style>
</head>
<body>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <div class="dashboard-header">
            <div class="welcome-text">
                <h2>Welcome back, <span>Admin!</span></h2>
                <p style="color: #333;">Here's what's happening with your events today.</p>
            </div>
            <div class="user-profile" style="display: flex; align-items: center; gap: 15px;">
                <a href="event_add.php" class="btn-create">
                    + Create New Event
                </a>
                <a href="admin_profile.php" class="admin-profile-link" title="Admin Profile">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 496 512"><!--!Font Awesome Free v5.15.4 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2026 Fonticons, Inc.--><path d="M248 8C111 8 0 119 0 256s111 248 248 248 248-111 248-248S385 8 248 8zm0 96c48.6 0 88 39.4 88 88s-39.4 88-88 88-88-39.4-88-88 39.4-88 88-88zm0 344c-58.7 0-111.3-26.6-146.5-68.2 18.8-35.4 55.6-59.8 98.5-59.8 2.4 0 4.8.4 7.1 1.1 13 4.2 26.6 6.9 40.9 6.9 14.3 0 28-2.7 40.9-6.9 2.3-.7 4.7-1.1 7.1-1.1 42.9 0 79.7 24.4 98.5 59.8C359.3 421.4 306.7 448 248 448z"/></svg>
                </a>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-info">
                    <h3>Total Events</h3>
                    <div class="count"><?php echo $count_events; ?></div>
                    <div style="font-size: 0.75rem; opacity: 0.8;">Event Terdaftar</div>
                </div>
                <div class="stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                </div>
            </div>
            
            <div class="stat-card green">
                <div class="stat-info">
                    <h3>Total Participants</h3>
                    <div class="count"><?php echo $count_participants; ?></div>
                    <div style="font-size: 0.75rem; opacity: 0.8;">Partisipan Aktif</div>
                </div>
                <div class="stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                </div>
            </div>

            <div class="stat-card orange">
                <div class="stat-info">
                    <h3>Registered Users</h3>
                    <div class="count"><?php echo $count_users; ?></div>
                    <div style="font-size: 0.75rem; opacity: 0.8;">User Akun</div>
                </div>
                <div class="stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><polyline points="17 11 19 13 23 9"></polyline></svg>
                </div>
            </div>

            <div class="stat-card" style="background: linear-gradient(135deg, #8e44ad, #9b59b6);">
                <div class="stat-info">
                    <h3>Sertifikat Tercetak</h3>
                    <div class="count"><?php echo $count_certificates; ?></div>
                    <div style="font-size: 0.75rem; opacity: 0.8;">Total Semua Event</div>
                </div>
                <div class="stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><path d="M8 11l4 4 4-4"></path></svg>
                </div>
            </div>
        </div>

        <!-- Action Button -->
        <!-- <div class="action-area">
            <div> this is a spacer </div>
            <a href="event_add.php" class="btn-create">
                + Create New Event
            </a>
        </div> -->

        <!-- Recent Activity & Charts -->
        <div class="activity-section">
            <!-- Left: Table -->
            <div class="recent-list">
                <div class="section-head">
                    <h3>Recent Event Activity</h3>
                    <a href="manage_events.php" style="color: var(--primary-color); font-size: 0.9rem;">View All</a>
                </div>
                
                <!-- Filter Controls -->
                <form method="GET" style="display: flex; justify-content: end; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
                    <select name="month" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                        <option value="">Semua Bulan</option>
                        <?php 
                        $months = [
                            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                        ];
                        foreach ($months as $num => $name) {
                            $selected = ($filter_month == $num) ? 'selected' : '';
                            echo "<option value='$num' $selected>$name</option>";
                        }
                        ?>
                    </select>
                    
                    <select name="year" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                        <option value="">Semua Tahun</option>
                        <?php 
                        $current_year = date('Y');
                        for ($y = $current_year; $y >= $current_year - 5; $y--) {
                            $selected = ($filter_year == $y) ? 'selected' : '';
                            echo "<option value='$y' $selected>$y</option>";
                        }
                        ?>
                    </select>
                    
                    <select name="status" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                        <option value="">Semua Status</option>
                        <option value="upcoming" <?php echo ($filter_status == 'upcoming') ? 'selected' : ''; ?>>Upcoming</option>
                        <option value="active" <?php echo ($filter_status == 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="past" <?php echo ($filter_status == 'past') ? 'selected' : ''; ?>>Past</option>
                    </select>
                    
                    <button type="submit" class="btn btn-primary" style="padding: 8px 20px; font-size: 0.9rem; border-radius: 6px;">Filter</button>
                    
                    <?php if ($filter_month || $filter_year || $filter_status): ?>
                        <a href="dashboard.php" class="btn btn-outline" style="padding: 8px 20px; font-size: 0.9rem; border-radius: 6px; text-decoration: none;">Reset</a>
                    <?php endif; ?>
                </form>
                
                <table class="activity-table">
                    <thead>
                        <tr>
                            <th>Event Name</th>
                            <th>Date Created</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($recent_events)): ?>
                            <tr><td colspan="3">No recent events found.</td></tr>
                        <?php else: ?>
                            <?php foreach($recent_events as $event): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($event['title']); ?></strong></td>
                                <td><?php echo date('d M Y', strtotime($event['created_at'])); ?></td>
                                <td>
                                    <span class="status-dot <?php echo $event['status']; ?>"></span>
                                    <?php echo ucfirst($event['status']); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Right: Chart -->
            <div class="chart-wrapper">
                <div class="section-head" style="width: 100%; justify-content: center; margin-bottom: 20px;">
                    <h3>Event Status</h3>
                </div>
                <div class="donut-chart" style="position: relative; display: flex; align-items: center; justify-content: center;">
                    <div style="text-align: center; z-index: 1;">
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--dark-blue);"><?php echo $count_events; ?></div>
                        <div style="font-size: 0.7rem; color: #666; text-transform: uppercase;">Total Events</div>
                    </div>
                </div>
                <div class="chart-legend">
                    <div class="legend-item">
                        <div style="display: flex; align-items: center;">
                            <div class="legend-color" style="background: #28A745;"></div> 
                            <span>Active</span>
                        </div>
                        <span class="count-badge"><?php echo $active; ?></span>
                    </div>
                    <div class="legend-item">
                        <div style="display: flex; align-items: center;">
                            <div class="legend-color" style="background: #FF8C00;"></div> 
                            <span>Upcoming</span>
                        </div>
                        <span class="count-badge"><?php echo $upcoming; ?></span>
                    </div>
                    <div class="legend-item">
                        <div style="display: flex; align-items: center;">
                            <div class="legend-color" style="background: #6c757d;"></div> 
                            <span>Past/Done</span>
                        </div>
                        <span class="count-badge"><?php echo $past; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>
