<?php
require_once '../config/config.php';

require_admin();

$event_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$event_id) { header("Location: manage_events.php"); exit; }

// Handle Delete
if (isset($_GET['delete'])) {
    csrf_require_get();
    $att_id = (int)$_GET['delete'];
    try {
        $pdo->prepare("DELETE FROM attendance WHERE id = ? AND event_id = ?")->execute([$att_id, $event_id]);
        header("Location: attendance_list.php?id=$event_id&msg=deleted");
        exit;
    } catch (Exception $e) {
        error_log('[Statify] delete_attendance: ' . $e->getMessage());
        $error = "Gagal menghapus data. Silakan coba lagi.";
    }
}

// Fetch Event Info
$stmt = $pdo->prepare("SELECT title FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

// Fetch Global Form Fields (Columns)
$stmt_fields = $pdo->prepare("SELECT id, field_label FROM form_fields WHERE event_id IS NULL AND form_type = 'attendance' ORDER BY order_position ASC");
$stmt_fields->execute();
$form_fields = $stmt_fields->fetchAll();

// Get filter parameters
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';
$filter_institution = $_GET['institution'] ?? '';
$filter_age_min = $_GET['age_min'] ?? '';
$filter_age_max = $_GET['age_max'] ?? '';

// Dynamic field filters
$dynamic_filters = [];
foreach ($form_fields as $field) {
    $filter_key = 'field_' . $field['id'];
    if (isset($_GET[$filter_key]) && $_GET[$filter_key] !== '') {
        $dynamic_filters[$field['id']] = $_GET[$filter_key];
    }
}

// Build query with filters
$sql_att = "SELECT DISTINCT a.id, a.created_at, u.fullname, u.institution, u.birth_date
            FROM attendance a 
            LEFT JOIN users u ON a.user_id = u.id 
            WHERE a.event_id = ?";
$params = [$event_id];

// Date range filter
if ($filter_date_from) {
    $sql_att .= " AND DATE(a.created_at) >= ?";
    $params[] = $filter_date_from;
}
if ($filter_date_to) {
    $sql_att .= " AND DATE(a.created_at) <= ?";
    $params[] = $filter_date_to;
}

// Institution filter
if ($filter_institution) {
    $sql_att .= " AND u.institution LIKE ?";
    $params[] = "%$filter_institution%";
}

// Dynamic field filters - need to join attendance_details
if (!empty($dynamic_filters)) {
    foreach ($dynamic_filters as $field_id => $filter_value) {
        $sql_att .= " AND EXISTS (
            SELECT 1 FROM attendance_details ad 
            WHERE ad.attendance_id = a.id 
            AND ad.form_field_id = ? 
            AND ad.field_value LIKE ?
        )";
        $params[] = $field_id;
        $params[] = "%$filter_value%";
    }
}

$sql_att .= " ORDER BY a.created_at DESC";

$stmt_att = $pdo->prepare($sql_att);
$stmt_att->execute($params);
$attendees_raw = $stmt_att->fetchAll();

// Age filter (post-processing since it's calculated)
$attendees = [];
foreach ($attendees_raw as $row) {
    $include = true;
    
    // Calculate age if birth_date exists
    if (!empty($row['birth_date'])) {
        $birthDate = new DateTime($row['birth_date']);
        $today = new DateTime();
        $age = $today->diff($birthDate)->y;
        
        if ($filter_age_min !== '' && $age < $filter_age_min) {
            $include = false;
        }
        if ($filter_age_max !== '' && $age > $filter_age_max) {
            $include = false;
        }
    } elseif ($filter_age_min !== '' || $filter_age_max !== '') {
        // If age filter is set but no birth_date, exclude
        $include = false;
    }
    
    if ($include) {
        $attendees[] = $row;
    }
}

// Fetch Details
$stmt_details = $pdo->prepare("
    SELECT ad.attendance_id, ad.form_field_id, ad.field_value 
    FROM attendance_details ad 
    JOIN attendance a ON ad.attendance_id = a.id 
    WHERE a.event_id = ?
");
$stmt_details->execute([$event_id]);
$all_details = $stmt_details->fetchAll(PDO::FETCH_GROUP); 

// Helper
function getFieldValue($att_id, $field_id, $details_map) {
    if (!isset($details_map[$att_id])) return '-';
    foreach ($details_map[$att_id] as $detail) {
        if ($detail['form_field_id'] == $field_id) return htmlspecialchars($detail['field_value']);
    }
    return '-';
}

// Get unique values for dynamic filters (for dropdowns)
function getUniqueFieldValues($pdo, $event_id, $field_id) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT ad.field_value 
        FROM attendance_details ad
        JOIN attendance a ON ad.attendance_id = a.id
        WHERE a.event_id = ? AND ad.form_field_id = ? AND ad.field_value != ''
        ORDER BY ad.field_value
    ");
    $stmt->execute([$event_id, $field_id]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Hadir - <?php echo htmlspecialchars($event['title']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/img/logo1.png">
    <style>
        /* Custom styling for attendance list page */
        .main-content {
            width: 100%;
            max-width: 100%;
            padding: 20px;
            box-sizing: border-box;
            overflow-x: hidden;
        }
        
        .table-responsive { 
            overflow-x: auto; 
            background: white; 
            border-radius: 10px; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.05); 
            padding: 20px; 
            width: 100%;
            box-sizing: border-box;
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            min-width: 600px; /* Minimum width for table */
        }
        
        th, td { 
            padding: 12px; 
            border-bottom: 1px solid #eee; 
            text-align: left; 
            white-space: nowrap; 
        }
        
        th { 
            background-color: #f8f9fa; 
            font-weight: 600; 
        }

        #anjayy {
            border-radius: 4px;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .main-content {
                padding: 10px;
            }
            
            .table-responsive {
                padding: 10px;
            }
        }
    </style>
</head>
<body>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content" >
        <div class="dashboard-header">
            <div class="welcome-text">
                <h2>Daftar Hadir <span>Event</span></h2>
                <p style="color: #888;"><?php echo htmlspecialchars($event['title']); ?></p>
            </div>
            <div class="user-profile">
                <a href="manage_events.php" class="btn btn-outline" style="padding: 8px 20px; text-decoration: none;">
                    ← Kembali ke Event
                </a>
            </div>
        </div>

         <!-- Summary Card -->
        <div style="margin-bottom: 20px; padding: 20px; background: linear-gradient(135deg, var(--primary-color) 0%, #00a896 100%); color: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,186,163,0.3); display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.9rem; opacity: 0.9; margin-bottom: 5px;">Total Kehadiran</div>
                <div style="font-size: 2rem; font-weight: bold;"><?php echo count($attendees); ?></div>
            </div>
        </div>

        <?php if (isset($_GET['msg']) && $_GET['msg']=='deleted'): ?>
            <div style="padding:15px; background:#ffebeb; color:#e74c3c; margin-bottom:20px; border-radius:10px;">Data berhasil dihapus.</div>
        <?php endif; ?>

        <!-- Filter Section -->
        <form method="GET" style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 20px;">
            <input type="hidden" name="id" value="<?php echo $event_id; ?>">
            
            <h3 style="margin-top: 0; margin-bottom: 20px; color: var(--dark-blue); border-bottom: 2px solid var(--primary-color); padding-bottom: 10px;">
                Filter 
            </h3>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px;">
                <!-- Date Range -->
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; color: #555;">Dari Tanggal:</label>
                    <input type="date" name="date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>" 
                           style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; color: #555;">Sampai Tanggal:</label>
                    <input type="date" name="date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>" 
                           style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                </div>
                
                <!-- Institution -->
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; color: #555;">Instansi:</label>
                    <input type="text" name="institution" value="<?php echo htmlspecialchars($filter_institution); ?>" 
                           placeholder="Cari instansi..." 
                           style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                </div>
                
                <!-- Age Range -->
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; color: #555;">Umur Min:</label>
                    <input type="number" name="age_min" value="<?php echo htmlspecialchars($filter_age_min); ?>" 
                           placeholder="Min" min="0" max="120"
                           style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; color: #555;">Umur Max:</label>
                    <input type="number" name="age_max" value="<?php echo htmlspecialchars($filter_age_max); ?>" 
                           placeholder="Max" min="0" max="120"
                           style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                </div>
                
                <!-- Dynamic Field Filters -->
                <?php foreach ($form_fields as $field): 
                    $unique_values = getUniqueFieldValues($pdo, $event_id, $field['id']);
                    if (count($unique_values) > 0 && count($unique_values) <= 50): // Only show if reasonable number of options
                ?>
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; color: #555;">
                        <?php echo htmlspecialchars($field['field_label']); ?>:
                    </label>
                    <select name="field_<?php echo $field['id']; ?>" 
                            style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                        <option value="">Semua</option>
                        <?php foreach ($unique_values as $value): 
                            $selected = (isset($_GET['field_' . $field['id']]) && $_GET['field_' . $field['id']] == $value) ? 'selected' : '';
                        ?>
                            <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($value); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; endforeach; ?>
            </div>
            
            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <button type="submit" class="btn btn-primary" style="padding: 10px 25px; font-size: 0.95rem; display:inline-flex; align-items:center;" id="anjayy">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:5px;"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                    Filter
                </button>

                <?php
                    $exp_params = $_GET;
                    $exp_params['type'] = 'attendance';
                    $exp_params['event_id'] = $event_id; // Explicitly enforce fields used by export script
                    // Note: script uses 'date_from', 'date_to', 'institution'. These match $_GET keys
                    $exp_url = "export_excel.php?" . http_build_query($exp_params);
                ?>
                <a href="<?php echo $exp_url; ?>" class="btn" style="background-color: #217346; color: white; padding: 10px 25px; font-size: 0.8rem; text-decoration: none; border-radius: 4px;">
                    Export Excel
                </a>
                
                <?php if ($filter_date_from || $filter_date_to || $filter_institution || $filter_age_min || $filter_age_max || !empty($dynamic_filters)): ?>
                    <a href="?id=<?php echo $event_id; ?>" class="btn btn-outline" style="padding: 10px 25px; font-size: 0.95rem; text-decoration: none;">
                        ✖ Reset Filter
                    </a>
                    <span style="color: #666; font-size: 0.9rem; margin-left: 10px;">
                        <strong><?php echo count($attendees); ?></strong> hasil ditemukan
                    </span>
                <?php endif; ?>
            </div>
        </form>

        <!-- Table Section -->
        <div class="table-responsive" style="background: white; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); padding: 20px; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; min-width: 800px;">
                <thead>
                    <tr style="background-color: #f8f9fa;">
                        <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: left; white-space: nowrap; font-weight: 600;">No</th>
                        <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: left; white-space: nowrap; font-weight: 600;">Waktu</th>
                        <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: left; white-space: nowrap; font-weight: 600;">Nama (User)</th>
                        <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: left; white-space: nowrap; font-weight: 600;">Instansi (User)</th>
                        <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: left; white-space: nowrap; font-weight: 600;">Tgl Lahir</th>
                        <!-- Dynamic Columns -->
                        <?php foreach ($form_fields as $field): ?>
                            <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: left; white-space: nowrap; font-weight: 600;"><?php echo htmlspecialchars($field['field_label']); ?></th>
                        <?php endforeach; ?>
                        <th style="padding: 12px; border-bottom: 2px solid #dee2e6; text-align: center; white-space: nowrap; font-weight: 600;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendees)): ?>
                        <tr>
                            <td colspan="<?php echo 5 + count($form_fields); ?>" style="text-align:center; padding: 30px; color: #999;">
                                Belum ada data hadir.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($attendees as $i => $row): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 12px;"><?php echo $i + 1; ?></td>
                            <td style="padding: 12px; white-space: nowrap;"><?php echo date('d M Y H:i', strtotime($row['created_at'])); ?></td>
                            <td style="padding: 12px;">
                                <?php echo $row['fullname'] ? htmlspecialchars($row['fullname']) : '<span style="color:#999; font-style:italic;">Guest</span>'; ?>
                            </td>
                            <td style="padding: 12px;">
                                <?php echo $row['institution'] ? htmlspecialchars($row['institution']) : '-'; ?>
                            </td>
                            <td style="padding: 12px;">
                                <?php echo $row['birth_date'] ? date('d M Y', strtotime($row['birth_date'])) : '-'; ?>
                            </td>
                            <!-- Dynamic Values -->
                            <?php foreach ($form_fields as $field): ?>
                                <td style="padding: 12px;"><?php echo getFieldValue($row['id'], $field['id'], $all_details); ?></td>
                            <?php endforeach; ?>
                            <td style="padding: 12px; text-align: center;">
                                <a href="?id=<?php echo $event_id; ?>&delete=<?php echo (int)$row['id']; ?>&csrf_token=<?php echo e(csrf_token()); ?>" 
                                   onclick="return confirm('Hapus data kehadiran ini?')" 
                                   style="color:#e74c3c; text-decoration:none; font-weight:bold; padding: 5px 10px; border: 1px solid #e74c3c; border-radius: 4px; display: inline-block; transition: all 0.3s;">
                                    🗑️ Hapus
                                </a>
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
