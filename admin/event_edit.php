<?php
require_once '../config/config.php';

require_admin();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) { header("Location: dashboard.php"); exit; }

// Fetch existing data
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$id]);
$event = $stmt->fetch();
if (!$event) { die("Event not found"); }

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
    
    // Image handling (update only if new file uploaded)
    $image_part = "";
    $params = [
        ':title' => $title,
        ':description' => $description,
        ':date' => $date,
        ':start_time' => $start_time,
        ':location' => $location,
        ':status' => $status,
        ':event_number' => $event_number,
        ':id' => $id
    ];

    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        // Upload aman: cek isi file, gambar ulang, nama acak (lihat config/upload.php)
        [$ok, $result] = save_uploaded_image($_FILES['image'], APP_ROOT . '/uploads', 'uploads', 5242880);
        if (!$ok) { die('Gambar event: ' . e($result)); }
        $image_path = $result;
        
        $sql = "UPDATE events SET title=:title, event_number=:event_number, description=:description, event_date=:date, start_time=:start_time, location=:location, status=:status, image_path=:image_path WHERE id=:id";
        $params[':image_path'] = $image_path;
    } else {
        $sql = "UPDATE events SET title=:title, event_number=:event_number, description=:description, event_date=:date, start_time=:start_time, location=:location, status=:status WHERE id=:id";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Event - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/img/logo1.png">
</head>
<body>
    <div class="container" style="max-width:600px; margin-top:30px;">
        <a href="dashboard.php" class="btn btn-secondary">&larr; Kembali</a>
        <h2>Edit Event</h2>
        <form method="POST" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>
            <div class="form-group" style="margin-bottom:15px;">
                <label>Judul Event</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($event['title']); ?>" required style="width:100%; padding:8px;">
            </div>
            <div class="form-group" style="margin-bottom:15px;">
                <label>Nomor Kegiatan (untuk Sertifikat)</label>
                <input type="text" name="event_number" value="<?php echo htmlspecialchars($event['event_number'] ?? ''); ?>" placeholder="Contoh: 001/STATIFY/2026" style="width:100%; padding:8px;">
            </div>
            <div class="form-group" style="margin-bottom:15px;">
                <label>Deskripsi</label>
                <textarea name="description" rows="4" style="width:100%; padding:8px;"><?php echo htmlspecialchars($event['description']); ?></textarea>
            </div>
            <div class="form-group" style="margin-bottom:15px;">
                <label>Tanggal</label>
                <input type="date" name="date" value="<?php echo $event['event_date']; ?>" required style="width:100%; padding:8px;">
            </div>
            <div class="form-group" style="margin-bottom:15px;">
                <label>Waktu Mulai</label>
                <input type="time" name="start_time" value="<?php echo $event['start_time']; ?>" required style="width:100%; padding:8px;">
            </div>
            <div class="form-group" style="margin-bottom:15px;">
                <label>Lokasi</label>
                <input type="text" name="location" value="<?php echo htmlspecialchars($event['location']); ?>" required style="width:100%; padding:8px;">
            </div>
             <div class="form-group" style="margin-bottom:15px;">
                <label>Ganti Gambar (Opsional)</label>
                <input type="file" name="image" accept="image/*">
                <small>Gambar saat ini: <?php echo $event['image_path']; ?></small>
            </div>
            <div class="form-group" style="margin-bottom:15px;">
                <label>Status</label>
                <select name="status" style="width:100%; padding:8px;">
                    <option value="upcoming" <?php if($event['status']=='upcoming') echo 'selected'; ?>>Upcoming</option>
                    <option value="active" <?php if($event['status']=='active') echo 'selected'; ?>>Active</option>
                    <option value="past" <?php if($event['status']=='past') echo 'selected'; ?>>Selesai</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Update Event</button>
        </form>
    </div>
</body>
</html>
