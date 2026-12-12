<?php
require_once '../config/config.php';

// Auth Check
require_admin();

// Handle Delete
if (isset($_GET['delete'])) {
    csrf_require_get();
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM events WHERE id = :id");
    $stmt->execute([':id' => $id]);
    header("Location: manage_events.php");
    exit;
}

// Handle Update Status
if (isset($_POST['update_status'])) {
    csrf_require_post();
    $id = (int)$_POST['event_id'];
    $status = $_POST['status'] ?? '';
    if (!in_array($status, ['upcoming', 'active', 'past'], true)) { die('Status tidak valid.'); }
    $stmt = $pdo->prepare("UPDATE events SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    header("Location: manage_events.php");
    exit;
}

// Get filter parameters
$filter_month = $_GET['month'] ?? '';
$filter_year = $_GET['year'] ?? '';
$filter_status = $_GET['status'] ?? '';

// Build query with filters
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

$query .= " ORDER BY event_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Event - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/img/logo1.png">
    <style>
        #eventTable {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        #eventTable th, #eventTable td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>
    <!-- Main Content -->
    <main class="main-content">
        <div class="dashboard-header">
            <div class="welcome-text">
                <h2>Pengelolaan Event <span>Admin</span></h2>
                <p style="color: #333;">Kelola status event dan semua jenis peserta yang mengikuti event tersebut</p>
            </div>
            <div class="user-profile">
                <a href="admin_profile.php" class="admin-profile-link" title="Admin Profile">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 496 512"><!--!Font Awesome Free v5.15.4 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2026 Fonticons, Inc.--><path d="M248 8C111 8 0 119 0 256s111 248 248 248 248-111 248-248S385 8 248 8zm0 96c48.6 0 88 39.4 88 88s-39.4 88-88 88-88-39.4-88-88 39.4-88 88-88zm0 344c-58.7 0-111.3-26.6-146.5-68.2 18.8-35.4 55.6-59.8 98.5-59.8 2.4 0 4.8.4 7.1 1.1 13 4.2 26.6 6.9 40.9 6.9 14.3 0 28-2.7 40.9-6.9 2.3-.7 4.7-1.1 7.1-1.1 42.9 0 79.7 24.4 98.5 59.8C359.3 421.4 306.7 448 248 448z"/></svg>
                </a>
            </div>
        </div>

        <!-- Filter Controls -->
        <form method="GET" style="display: flex; justify-content: space-between; gap: 10px; margin: 20px 0; flex-wrap: wrap; align-items: center; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
            <span style="display: flex; gap: 10px; align-items: center;">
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
                
                <button type="submit" class="btn btn-primary" style="padding: 10px 20px; font-size: 0.8rem; border-radius: 6px; display:inline-flex; align-items:center; margin-top: 2px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:5px;"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                    Filter
                </button>
                
                <?php
                    // Build querystring for export
                    $q_params = ['type' => 'events', 'month' => $filter_month, 'year' => $filter_year, 'status' => $filter_status];
                    $export_url = "export_excel.php?" . http_build_query($q_params);
                ?>
                <a href="<?php echo $export_url; ?>" class="btn" style="background-color: #217346; color: white; padding: 8px 20px; font-size: 0.8rem; border-radius: 6px; text-decoration: none;">
                    Export Excel
                </a>

                
                <?php if ($filter_month || $filter_year || $filter_status): ?>
                    <a href="manage_events.php" class="btn btn-outline" style="padding: 8px 20px; font-size: 0.9rem; border-radius: 6px; text-decoration: none;">
                        ✖ Reset
                    </a>
                    <span style="color: #666; font-size: 0.85rem; margin-left: 10px;">
                        (<?php echo count($events); ?> event ditemukan)
                    </span>
                <?php endif; ?>
            </span>

            <a styles="justify-self: start;"href="event_add.php" class="btn-create">
                + Create New Event
            </a>
        </form>

        <div class="table-responsive">
            <table id="eventTable">
                <thead>
                    <tr>
                        <th style="text-align:center; min-width: 50px;">ID</th>
                        <th style="text-align:center; min-width: 50px;">Nomor</th>
                        <th style="text-align:center; min-width: 150px;">Judul Event</th>
                        <th style="text-align:center; min-width: 150px;">Tanggal</th>
                        <th style="text-align:center; min-width: 150px;">Status Event</th>
                        <th style="text-align:center; min-width: 150px;">Peserta</th>

                        <th style="text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($events)): ?>
                        <tr><td colspan="8" style="text-align:center; padding:30px; color:#999;">Belum ada event.</td></tr>
                    <?php else: ?>
                        <?php foreach ($events as $event): ?>
                        <tr>
                            <td><?php echo $event['id']; ?></td>
                            <td style="font-size: 0.85rem; color: #666;"><?php echo htmlspecialchars($event['event_number'] ?? '-'); ?></td>
                            <td><strong><?php echo htmlspecialchars($event['title']); ?></strong></td>
                            <td><?php echo date('d M Y', strtotime($event['event_date'])); ?></td>
                            <td>
                                <form method="POST" style="margin:0;">
    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                    <input type="hidden" name="update_status" value="1">
                                    <select name="status" onchange="this.form.submit()" style="padding:5px 10px; border-radius:20px; border:none; font-size:0.85rem; cursor:pointer; font-weight:bold; <?php 
                                        if($event['status'] == 'upcoming') echo 'background-color:#fff8e1; color:#FF8C00;';
                                        elseif($event['status'] == 'active') echo 'background-color:#d4edda; color:#28A745;'; 
                                        else echo 'background-color:#e2e3e5; color:#6c757d;'; 
                                    ?>">
                                        <option value="upcoming" <?php echo $event['status'] == 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                                        <option value="active" <?php echo $event['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="past" <?php echo $event['status'] == 'past' ? 'selected' : ''; ?>>Selesai</option>
                                    </select>
                                </form>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                <a href="event_participants.php?id=<?php echo $event['id']; ?>" class="btn btn-outline" style="padding: 5px 10px; font-size: 0.8rem; background-color: #f0faff; border-color: #0056B3; color: #0056B3; border-radius:15px;">
                                    Lihat Peserta
                                </a>
                                <a href="attendance_list.php?id=<?php echo $event['id']; ?>" class="btn btn-outline" style="padding: 5px 10px; font-size: 0.8rem; background-color: #fff9e6; border-color: #FF8C00; color: #FF8C00; border-radius:15px; display:block; margin-top:5px;">
                                    Daftar Hadir
                                </a>
                                </div>
                            </td>
                            <td class="action-links">
                                <div style="display: flex; gap: 2px;">
                                    <a href="event_edit.php?id=<?php echo $event['id']; ?>" class="btn-icon edit" title="Edit Event">✏️</a>
                                <a href="?delete=<?php echo (int)$event['id']; ?>&csrf_token=<?php echo e(csrf_token()); ?>" onclick="return confirm('Hapus event ini?')" class="btn-icon delete" title="Hapus Event">🗑️</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>
