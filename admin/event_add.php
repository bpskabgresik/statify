<?php
require_once '../config/config.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_post();
    $title = $_POST['title'];
    $description = $_POST['description'];
    $date = $_POST['date'];
    $start_time = $_POST['start_time'];
    $location = $_POST['location'];
    $status = $_POST['status'];
    $event_number = $_POST['event_number'];
    if (!in_array($status, ['upcoming', 'active', 'past'], true)) { die('Status tidak valid.'); }
    
    // Image Upload (Simple)
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        // Upload aman: cek isi file, gambar ulang, nama acak (lihat config/upload.php)
        [$ok, $result] = save_uploaded_image($_FILES['image'], APP_ROOT . '/uploads', 'uploads', 5242880);
        if (!$ok) { die('Gambar event: ' . e($result)); }
        $image_path = $result;
    }

    $sql = "INSERT INTO events (title, event_number, description, event_date, start_time, location, image_path, status) 
            VALUES (:title, :event_number, :description, :date, :start_time, :location, :image_path, :status)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':title' => $title,
        ':event_number' => $event_number,
        ':description' => $description,
        ':date' => $date,
        ':start_time' => $start_time,
        ':location' => $location,
        ':image_path' => $image_path,
        ':status' => $status
    ]);

    // Also Insert Default Form Fields (Gender, Age, Status, Motivation)
    $event_id = $pdo->lastInsertId();
    $defaults = [
        ['label' => 'Jenis Kelamin', 'type' => 'select', 'options' => 'Laki-laki,Perempuan'],
        ['label' => 'Umur', 'type' => 'number', 'options' => ''],
        ['label' => 'Asal Instansi/Status', 'type' => 'text', 'options' => ''],
        ['label' => 'Motivasi', 'type' => 'textarea', 'options' => '']
    ];

    $sql_field = "INSERT INTO form_fields (event_id, field_label, field_type, field_options) VALUES (:eid, :lbl, :type, :opts)";
    $stmt_field = $pdo->prepare($sql_field);
    foreach ($defaults as $field) {
        $stmt_field->execute([
            ':eid' => $event_id,
            ':lbl' => $field['label'],
            ':type' => $field['type'],
            ':opts' => $field['options']
        ]);
    }

    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Event - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/img/logo1.png">
    <style>
        /* Decorative Corners */
        .decoration {
            position: absolute;
            width: 150px;
            height: 150px;
            border-radius: 20px;
            z-index: 0; /* Behind form (z-index 1) but inside main content */
            opacity: 0.6;
            pointer-events: none;
        }
        .dec-top-left { top: -20px; left: -20px; background: #2ecc71; transform: rotate(45deg); }
        .dec-top-right { top: -20px; right: -20px; background: #3498db; transform: rotate(45deg); }
        .dec-bottom-left { bottom: -20px; left: -20px; background: #e67e22; transform: rotate(45deg); }
        .dec-bottom-right { bottom: -20px; right: -20px; background: #27ae60; transform: rotate(45deg); }
    </style>
</head>
<body>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content" style="position: relative; overflow: hidden; min-height: 100vh;">
        
        <!-- Decorative Elements inside Main Content -->
        <div class="decoration dec-top-left"></div>
        <div class="decoration dec-top-right"></div>
        <div class="decoration dec-bottom-left"></div>
        <div class="decoration dec-bottom-right"></div>

        <div class="top-bar" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; position: relative; z-index: 2;">
            <h2 class="page-title" style="color: var(--dark-blue); font-size: 1.8rem;">Tambah Event Baru</h2>
            <a href="dashboard.php" class="btn btn-secondary">&larr; Kembali</a>
        </div>

        <div class="table-container" style="max-width: 800px; margin: 0 auto; position: relative; z-index: 2;">
            <form method="POST" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--dark-blue); font-weight: 600;">Judul Event</label>
                    <input type="text" name="title" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem;">
                </div>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--dark-blue); font-weight: 600;">Nomor Kegiatan (untuk Sertifikat)</label>
                    <input type="text" name="event_number" placeholder="Contoh: 001/STATIFY/2026" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem;">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--dark-blue); font-weight: 600;">Deskripsi</label>
                    <textarea name="description" rows="4" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem; font-family: inherit;"></textarea>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; color: var(--dark-blue); font-weight: 600;">Tanggal</label>
                        <input type="date" name="date" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem;">
                    </div>
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; color: var(--dark-blue); font-weight: 600;">Waktu Mulai</label>
                        <input type="time" name="start_time" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem;">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--dark-blue); font-weight: 600;">Lokasi</label>
                    <input type="text" name="location" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem;">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--dark-blue); font-weight: 600;">Gambar Pamflet</label>
                    <input type="file" name="image" accept="image/*" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; background: #f8f9fa;">
                </div>

                <div class="form-group" style="margin-bottom: 30px;">
                    <label style="display: block; margin-bottom: 8px; color: var(--dark-blue); font-weight: 600;">Status Awal</label>
                    <select name="status" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem;">
                        <option value="upcoming">Upcoming (Akan Datang)</option>
                        <option value="active">Active (Sedang Berlangsung)</option>
                        <option value="past">Past (Selesai)</option>
                    </select>
                </div>

                <div style="text-align: right;">
                    <button type="submit" class="btn btn-primary" style="padding: 12px 30px; font-size: 1rem;">Simpan Event</button>
                </div>
            </form>
        </div>
    </main>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>
