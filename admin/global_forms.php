<?php
require_once '../config/config.php';

require_admin();

$form_type = $_GET['type'] ?? 'attendance'; // Default to attendance
if (!in_array($form_type, ['attendance', 'participant'], true)) { $form_type = 'attendance'; }

// Add Field logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_field'])) {
    csrf_require_post();
    $label = $_POST['label'];
    $type = $_POST['type'];
    $options = $_POST['options'] ?? '';
    
    // Get max order position for global fields (event_id IS NULL)
    $stmt_max = $pdo->prepare("SELECT COALESCE(MAX(order_position), 0) + 1 as next_order FROM form_fields WHERE event_id IS NULL AND form_type = ?");
    $stmt_max->execute([$form_type]);
    $next_order = $stmt_max->fetchColumn();
    
    $stmt = $pdo->prepare("INSERT INTO form_fields (event_id, field_label, field_type, field_options, order_position, form_type) VALUES (NULL, ?, ?, ?, ?, ?)");
    $stmt->execute([$label, $type, $options, $next_order, $form_type]);
    header("Location: global_forms.php?type=$form_type");
    exit;
}

// Delete Field logic
if (isset($_GET['delete_field'])) {
    csrf_require_get();
    $fid = (int)$_GET['delete_field'];
    $pdo->prepare("DELETE FROM form_fields WHERE id = ?")->execute([$fid]);
    header("Location: global_forms.php?type=$form_type");
    exit;
}

// Move Up logic
if (isset($_GET['move_up'])) {
    csrf_require_get();
    $fid = (int)$_GET['move_up'];
    
    // Get current field
    $stmt = $pdo->prepare("SELECT order_position FROM form_fields WHERE id = ?");
    $stmt->execute([$fid]);
    $current_order = $stmt->fetchColumn();
    
    // Get previous field
    $stmt_prev = $pdo->prepare("SELECT id, order_position FROM form_fields WHERE event_id IS NULL AND form_type = ? AND order_position < ? ORDER BY order_position DESC LIMIT 1");
    $stmt_prev->execute([$form_type, $current_order]);
    $prev_field = $stmt_prev->fetch();
    
    if ($prev_field) {
        $pdo->prepare("UPDATE form_fields SET order_position = ? WHERE id = ?")->execute([$prev_field['order_position'], $fid]);
        $pdo->prepare("UPDATE form_fields SET order_position = ? WHERE id = ?")->execute([$current_order, $prev_field['id']]);
    }
    
    header("Location: global_forms.php?type=$form_type");
    exit;
}

// Move Down logic
if (isset($_GET['move_down'])) {
    csrf_require_get();
    $fid = (int)$_GET['move_down'];
    
    // Get current field
    $stmt = $pdo->prepare("SELECT order_position FROM form_fields WHERE id = ?");
    $stmt->execute([$fid]);
    $current_order = $stmt->fetchColumn();
    
    // Get next field
    $stmt_next = $pdo->prepare("SELECT id, order_position FROM form_fields WHERE event_id IS NULL AND form_type = ? AND order_position > ? ORDER BY order_position ASC LIMIT 1");
    $stmt_next->execute([$form_type, $current_order]);
    $next_field = $stmt_next->fetch();
    
    if ($next_field) {
        $pdo->prepare("UPDATE form_fields SET order_position = ? WHERE id = ?")->execute([$next_field['order_position'], $fid]);
        $pdo->prepare("UPDATE form_fields SET order_position = ? WHERE id = ?")->execute([$current_order, $next_field['id']]);
    }
    
    header("Location: global_forms.php?type=$form_type");
    exit;
}

$fields = $pdo->prepare("SELECT * FROM form_fields WHERE event_id IS NULL AND form_type = ? ORDER BY order_position ASC");
$fields->execute([$form_type]);
$current_fields = $fields->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Form Global - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/img/logo1.png">
    <style>
         .container-sm { max-width: 800px; margin: 30px auto; }
         .field-list { list-style: none; padding: 0; }
         .field-item { 
             background: #f9f9f9; 
             padding: 15px; 
             margin-bottom: 10px; 
             display: flex; 
             justify-content: space-between; 
             align-items: center; 
             border: 1px solid #eee; 
             border-radius: 5px;
             transition: all 0.2s ease;
         }
         .field-item:hover {
             background: #f0f0f0;
             box-shadow: 0 2px 5px rgba(0,0,0,0.1);
         }
         .field-info {
             flex: 1;
         }
         .field-actions {
             display: flex;
             gap: 8px;
             align-items: center;
         }
         .order-controls {
             display: flex;
             flex-direction: column;
             gap: 2px;
             margin-right: 10px;
         }
         .order-btn {
             background: var(--primary-color);
             color: white;
             border: none;
             width: 30px;
             height: 25px;
             border-radius: 4px;
             cursor: pointer;
             font-size: 14px;
             display: flex;
             align-items: center;
             justify-content: center;
             transition: all 0.2s;
             text-decoration: none;
         }
         .order-btn:hover {
             background: var(--dark-blue);
             transform: scale(1.05);
         }
         .order-btn:disabled {
             background: #ccc;
             cursor: not-allowed;
             opacity: 0.5;
         }
         .delete-btn {
             color: red;
             font-weight: bold;
             text-decoration: none;
             padding: 5px 10px;
             border-radius: 4px;
             transition: all 0.2s;
         }
         .delete-btn:hover {
             background: #fee;
         }
         .field-form { background: #eefbf9; padding: 20px; border-radius: 10px; margin-top: 30px; }
         .order-number {
             background: var(--dark-blue);
             color: white;
             width: 30px;
             height: 30px;
             border-radius: 50%;
             display: flex;
             align-items: center;
             justify-content: center;
             font-weight: bold;
             font-size: 14px;
             margin-right: 15px;
         }
    </style>
</head>
<body>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container-sm">
            <h2 style="margin-top:20px;">Kelola Global Form: <?php echo $form_type == 'attendance' ? 'Daftar Hadir' : 'Partisipan'; ?></h2>
            <p>Formulir ini akan digunakan untuk <strong>semua event</strong>.</p>

            <?php if (empty($current_fields)): ?>
                <p style="text-align:center; padding:30px; background:#f9f9f9; border-radius:10px; color:#999;">
                    Belum ada field global. Tambahkan field pertama di bawah.
                </p>
            <?php else: ?>
            <ul class="field-list">
                <?php 
                $total_fields = count($current_fields);
                foreach ($current_fields as $index => $field): 
                ?>
                <li class="field-item">
                    <div style="display: flex; align-items: center; flex: 1;">
                        <div class="order-number"><?php echo $index + 1; ?></div>
                        <div class="field-info">
                            <strong><?php echo htmlspecialchars($field['field_label']); ?></strong>
                            <span class="badge" style="background:#ddd; color:#333; margin-left:10px;"><?php echo $field['field_type']; ?></span>
                            <?php if($field['field_type'] == 'select'): ?>
                                <br><small>Opsi: <?php echo htmlspecialchars($field['field_options']); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="field-actions">
                        <div class="order-controls">
                            <?php if ($index > 0): ?>
                                <a href="?type=<?php echo $form_type; ?>&move_up=<?php echo (int)$field['id']; ?>&csrf_token=<?php echo e(csrf_token()); ?>" class="order-btn" title="Pindah ke atas">↑</a>
                            <?php else: ?>
                                <span class="order-btn" style="background:#ccc; cursor:not-allowed;">↑</span>
                            <?php endif; ?>
                            
                            <?php if ($index < $total_fields - 1): ?>
                                <a href="?type=<?php echo $form_type; ?>&move_down=<?php echo (int)$field['id']; ?>&csrf_token=<?php echo e(csrf_token()); ?>" class="order-btn" title="Pindah ke bawah">↓</a>
                            <?php else: ?>
                                <span class="order-btn" style="background:#ccc; cursor:not-allowed;">↓</span>
                            <?php endif; ?>
                        </div>
                        <a href="?type=<?php echo $form_type; ?>&delete_field=<?php echo (int)$field['id']; ?>&csrf_token=<?php echo e(csrf_token()); ?>" onclick="return confirm('Hapus field ini?')" class="delete-btn">&times; Hapus</a>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>

            <div class="field-form">
                <h3>Tambah Input Baru</h3>
                <form method="POST">
    <?php echo csrf_field(); ?>
                    <input type="hidden" name="add_field" value="1">
                    <div style="display:flex; gap:10px; margin-bottom:10px;">
                        <input type="text" name="label" placeholder="Nama Label (misal: No HP)" required style="flex:2; padding:8px;">
                        <select name="type" style="flex:1; padding:8px;" id="typeSelect" onchange="toggleOptions()">
                            <option value="text">Teks Singkat</option>
                            <option value="email">Email</option>
                            <option value="number">Angka</option>
                            <option value="date">Tanggal</option>
                            <option value="textarea">Teks Panjang</option>
                            <option value="select">Pilihan (Dropdown)</option>
                        </select>
                    </div>
                    <div id="optionsDiv" style="display:none; margin-bottom:10px;">
                        <input type="text" name="options" placeholder="Pilihan (pisahkan dengan koma, misal: A,B,C)" style="width:100%; padding:8px;">
                    </div>
                    <button type="submit" class="btn btn-primary">Tambahkan ke Global Form</button>
                    <small style="display:block; margin-top:10px; color:#666;">Field baru akan ditambahkan untuk semua event.</small>
                </form>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
    function toggleOptions() {
        var type = document.getElementById('typeSelect').value;
        var opts = document.getElementById('optionsDiv');
        if (type === 'select') {
            opts.style.display = 'block';
        } else {
            opts.style.display = 'none';
        }
    }
</script>
</body>
</html>
