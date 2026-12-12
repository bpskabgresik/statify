<?php
require_once '../config/config.php';

// Auth Check
require_admin();

$event_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$event_id) {
    header("Location: manage_events.php");
    exit;
}

// Fetch Event Details
$stmt = $pdo->prepare("SELECT title FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event) {
    die("Event tidak ditemukan.");
}

// Handle Delete Participant
if (isset($_GET['delete_participant'])) {
    csrf_require_get();
    $pid = (int)$_GET['delete_participant'];
    
    try {
        $pdo->beginTransaction();
        
        $pdo->prepare("DELETE FROM participant_details WHERE participant_id = ?")->execute([$pid]);
        $pdo->prepare("DELETE FROM participants WHERE id = ? AND event_id = ?")->execute([$pid, $event_id]);
        
        $pdo->commit();
        header("Location: event_participants.php?id=$event_id&msg=deleted");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('[Statify] delete_participant: ' . $e->getMessage());
        die("Gagal menghapus data. Silakan coba lagi.");
    }
}

// Fetch Form Fields first
$stmt_fields = $pdo->prepare("SELECT * FROM form_fields WHERE event_id IS NULL AND form_type = 'participant' ORDER BY order_position ASC");
$stmt_fields->execute();
$form_fields = $stmt_fields->fetchAll();

// Get filter parameters
$search = $_GET['search'] ?? '';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';
$filter_gender = $_GET['gender'] ?? '';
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

// Build Query with filters
$sql = "
    SELECT DISTINCT p.id as participant_id, p.registered_at, u.username, u.email, u.gender, u.institution, u.birth_date
    FROM participants p
    JOIN users u ON p.user_id = u.id
    WHERE p.event_id = :event_id
";

$params = [':event_id' => $event_id];

// Search filter
if ($search) {
    $sql .= " AND (u.username LIKE :search OR u.email LIKE :search OR u.institution LIKE :search)";
    $params[':search'] = "%$search%";
}

// Date range filter
if ($filter_date_from) {
    $sql .= " AND DATE(p.registered_at) >= :date_from";
    $params[':date_from'] = $filter_date_from;
}
if ($filter_date_to) {
    $sql .= " AND DATE(p.registered_at) <= :date_to";
    $params[':date_to'] = $filter_date_to;
}

// Gender filter
if ($filter_gender) {
    $sql .= " AND u.gender = :gender";
    $params[':gender'] = $filter_gender;
}

// Institution filter
if ($filter_institution) {
    $sql .= " AND u.institution LIKE :institution";
    $params[':institution'] = "%$filter_institution%";
}

// Dynamic field filters
if (!empty($dynamic_filters)) {
    foreach ($dynamic_filters as $field_id => $filter_value) {
        $sql .= " AND EXISTS (
            SELECT 1 FROM participant_details pd 
            WHERE pd.participant_id = p.id 
            AND pd.form_field_id = :field_id_$field_id 
            AND pd.field_value LIKE :field_val_$field_id
        )";
        $params[":field_id_$field_id"] = $field_id;
        $params[":field_val_$field_id"] = "%$filter_value%";
    }
}

$sql .= " ORDER BY p.registered_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$participants_raw = $stmt->fetchAll();

// Age filter (post-processing)
$participants = [];
foreach ($participants_raw as $row) {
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
        $participants[] = $row;
    }
}

// Helper function for unique values
function getUniqueParticipantFieldValues($pdo, $event_id, $field_id) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT pd.field_value 
        FROM participant_details pd
        JOIN participants p ON pd.participant_id = p.id
        WHERE p.event_id = ? AND pd.form_field_id = ? AND pd.field_value != ''
        ORDER BY pd.field_value
    ");
    $stmt->execute([$event_id, $field_id]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Peserta Event - <?php echo htmlspecialchars($event['title']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/img/logo1.png">
    <style>
        /* Custom styling for participants page */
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
            min-width: 600px;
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
        
        /* Modal for Details */
        .modal { display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4); }
        .modal-content { background-color: #fefefe; margin: 10% auto; padding: 20px; border: 1px solid #888; width: 600px; max-width:90%; border-radius: 8px; }
        .close { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close:hover { color: black; }
        
        .detail-row {
            margin-bottom: 15px;
            border-bottom: 1px solid #eee;
            padding-bottom: 5px;
        }
        .detail-label { font-weight: bold; display: block; color: var(--dark-blue); }
        .detail-value { color: #555; }

        #anjayyyy {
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
    <main class="main-content">
        <div class="dashboard-header">
            <div class="welcome-text">
                <h2>Data Peserta <span>Event</span></h2>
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
                <div style="font-size: 0.9rem; opacity: 0.9; margin-bottom: 5px;">Total Peserta</div>
                <div style="font-size: 2rem; font-weight: bold;"><?php echo count($participants); ?></div>
            </div>
        </div>

        <!-- Check for Msg -->
        <?php if (isset($_GET['msg']) && $_GET['msg']=='deleted'): ?>
            <div style="padding:15px; background:#ffebeb; color:#e74c3c; margin-bottom:20px; border-radius:10px;">Peserta berhasil dihapus.</div>
        <?php endif; ?>

        <!-- Comprehensive Filter Section -->
        <form method="GET" style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 20px;">
            <input type="hidden" name="id" value="<?php echo $event_id; ?>">
            
            <h3 style="margin-top: 0; margin-bottom: 20px; color: var(--dark-blue); border-bottom: 2px solid var(--primary-color); padding-bottom: 10px;">
                Filter Data Peserta
            </h3>
            
            <!-- Search Bar -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; color: #555;">Pencarian Cepat:</label>
                <input type="text" name="search" placeholder="Cari nama, email, atau instansi..." value="<?php echo htmlspecialchars($search); ?>"
                       style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.95rem;">
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px;">
                <!-- Date Range -->
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; color: #555;">Terdaftar Dari:</label>
                    <input type="date" name="date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>" 
                           style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                </div>
                
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; color: #555;">Terdaftar Sampai:</label>
                    <input type="date" name="date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>" 
                           style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                </div>
                
                <!-- Gender -->
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; color: #555;">Jenis Kelamin:</label>
                    <select name="gender" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                        <option value="">Semua</option>
                        <option value="Laki-laki" <?php echo ($filter_gender == 'Laki-laki') ? 'selected' : ''; ?>>Laki-laki</option>
                        <option value="Perempuan" <?php echo ($filter_gender == 'Perempuan') ? 'selected' : ''; ?>>Perempuan</option>
                    </select>
                </div>
                
                <!-- Institution -->
                <div>
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; color: #555;">Instansi:</label>
                    <input type="text" name="institution" value="<?php echo htmlspecialchars($filter_institution); ?>" 
                           placeholder="Filter instansi..." 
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
                    $unique_values = getUniqueParticipantFieldValues($pdo, $event_id, $field['id']);
                    if (count($unique_values) > 0 && count($unique_values) <= 50): // Only show if reasonable number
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
                <button type="submit" class="btn btn-primary" style="padding: 10px 25px; font-size: 0.95rem; display:inline-flex; align-items:center;" id="anjayyyy">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:5px;"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                    Filter
                </button>
                
                <?php
                    $exp_params = $_GET;
                    $exp_params['type'] = 'participants';
                    $exp_params['event_id'] = $event_id;
                    $exp_url = "export_excel.php?" . http_build_query($exp_params);
                ?>
                <a href="<?php echo $exp_url; ?>" class="btn" style="background-color: #217346; color: white; padding: 10px 25px; font-size: 0.8rem; text-decoration: none; border-radius: 4px;">
                    Export Excel
                </a>
                
                <?php if ($search || $filter_date_from || $filter_date_to || $filter_gender || $filter_institution || $filter_age_min || $filter_age_max || !empty($dynamic_filters)): ?>
                    <a href="?id=<?php echo $event_id; ?>" class="btn btn-outline" style="padding: 10px 25px; font-size: 0.95rem; text-decoration: none;">
                        ✖ Reset Semua Filter
                    </a>
                    <span style="color: #666; font-size: 0.9rem; margin-left: 10px;">
                        <strong><?php echo count($participants); ?></strong> peserta ditemukan
                    </span>
                <?php endif; ?>
            </div>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th>Nama Peserta</th>
                        <th>Email</th>
                        <th>Instansi</th>
                        <th>Jenis Kelamin</th>
                        <th>Tgl Daftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($participants)): ?>
                        <tr><td colspan="7" style="text-align:center; padding:30px; color:#999;">Belum ada peserta terdaftar.</td></tr>
                    <?php else: ?>
                        <?php 
                        $no = 1; 
                        foreach ($participants as $p): 
                            // Fallback Logic: If Profile data is missing, try to find in Form Details
                            if (empty($p['email']) || empty($p['institution']) || empty($p['gender'])) {
                                $stmt_details = $pdo->prepare("
                                    SELECT f.field_label, pd.field_value 
                                    FROM participant_details pd 
                                    JOIN form_fields f ON pd.form_field_id = f.id 
                                    WHERE pd.participant_id = ?
                                ");
                                $stmt_details->execute([$p['participant_id']]);
                                $details = $stmt_details->fetchAll(PDO::FETCH_KEY_PAIR); // label => value

                                // Map common labels to fields (Case-insensitive matching could be better, but simple for now)
                                foreach ($details as $label => $value) {
                                    $label = strtolower($label);
                                    if (empty($p['email']) && (strpos($label, 'email') !== false)) $p['email'] = $value;
                                    if (empty($p['institution']) && (strpos($label, 'instansi') !== false || strpos($label, 'institusi') !== false)) $p['institution'] = $value;
                                    if (empty($p['gender']) && (strpos($label, 'gender') !== false || strpos($label, 'kelamin') !== false)) $p['gender'] = $value;
                                }
                            }
                        ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><strong style="color:var(--dark-blue);"><?php echo htmlspecialchars($p['username']); ?></strong></td>
                            <td><?php echo htmlspecialchars($p['email'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($p['institution'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($p['gender'] ?? '-'); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($p['registered_at'])); ?></td>
                            <td>
                                <button onclick='viewDetails(<?php echo $p["participant_id"]; ?>)' class="btn btn-primary" style="padding: 5px 10px; font-size: 0.8rem; border-radius: 4px;">Detail</button>
                                <a href="?id=<?php echo $event_id; ?>&delete_participant=<?php echo (int)$p['participant_id']; ?>&csrf_token=<?php echo e(csrf_token()); ?>" onclick="return confirm('Hapus peserta ini? Data tidak bisa dikembalikan.')" style="color:#e74c3c; font-size: 0.9rem; margin-left:10px;">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- Modal -->
<div id="detailModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h3 style="margin-top:0; border-bottom:1px solid #ddd; padding-bottom:10px;">Detail Form Peserta</h3>
        <div id="modalBody" style="margin-top:15px; max-height: 400px; overflow-y:auto;">
            <!-- Content loaded via AJAX or JS -->
            <p>Memuat...</p>
        </div>
    </div>
</div>

<script>
    function viewDetails(participantId) {
        document.getElementById('detailModal').style.display = 'block';
        document.getElementById('modalBody').innerHTML = '<p>Memuat data...</p>';
        
        // Fetch Details via AJAX
        fetch('get_participant_details.php?id=' + participantId)
            .then(response => response.text())
            .then(data => {
                document.getElementById('modalBody').innerHTML = data;
            })
            .catch(err => {
                document.getElementById('modalBody').innerHTML = '<p style="color:red">Gagal memuat data.</p>';
            });
    }

    function closeModal() {
        document.getElementById('detailModal').style.display = 'none';
    }

    // Close window click
    window.onclick = function(event) {
        if (event.target == document.getElementById('detailModal')) {
            closeModal();
        }
    }
</script>

<?php include 'includes/scripts.php'; ?>
</body>
</html>
