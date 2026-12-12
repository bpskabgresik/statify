<?php
require_once '../config/config.php';

// Auth Check
require_admin();

// Handle Role Update
$update_msg = '';
if (isset($_POST['update_role'])) {
    csrf_require_post();
    $target_user_id = (int)$_POST['user_id'];
    $new_role = $_POST['role'] ?? '';
    
    if (!in_array($new_role, ['user', 'admin'], true)) {
        $update_msg = "Role tidak valid.";
    } elseif ($target_user_id === (int)$_SESSION['user_id']) {
        $update_msg = "Anda tidak dapat mengubah role akun Anda sendiri.";
    } else {
    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
    if ($stmt->execute([$new_role, $target_user_id])) {
        $update_msg = "Role berhasil diperbarui!";
    }
    }
}

// Handle Delete User
if (isset($_POST['delete_user'])) {
    csrf_require_post();
    $target_user_id = (int)$_POST['user_id'];
    
    // Prevent self-deletion
    if ($target_user_id == $_SESSION['user_id']) {
        $update_msg = "Anda tidak dapat menghapus akun Anda sendiri!";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Delete participant details
            $pdo->prepare("DELETE pd FROM participant_details pd JOIN participants p ON pd.participant_id = p.id WHERE p.user_id = ?")
                ->execute([$target_user_id]);
                
            // Delete participants
            $pdo->prepare("DELETE FROM participants WHERE user_id = ?")->execute([$target_user_id]);
            
            // Delete user
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$target_user_id]);
            
            $pdo->commit();
            $update_msg = "Akun pengguna berhasil dihapus!";
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('[Statify] delete_user: ' . $e->getMessage());
            $update_msg = "Gagal menghapus akun. Silakan coba lagi.";
        }
    }
}

// Fetch All Users with their registered events
// Complicated query to get comma separated events
$sql = "
    SELECT u.*, 
    (SELECT GROUP_CONCAT(e.title SEPARATOR ', ') 
     FROM participants p 
     JOIN events e ON p.event_id = e.id 
     WHERE p.user_id = u.id) as events_joined
    FROM users u
    ORDER BY u.fullname ASC
";
$users = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Pengguna - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/img/logo1.png">
</head>
<body>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <div class="dashboard-header">
            <div class="welcome-text">
                <h2>Pengelolaan Semua Akun <span>Admin</span></h2>
                <p style="color: #333;">Kelola semua akun terdaftar</p>
            </div>
            <div class="user-profile">
                <a href="admin_profile.php" class="admin-profile-link" title="Admin Profile">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 496 512"><!--!Font Awesome Free v5.15.4 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2026 Fonticons, Inc.--><path d="M248 8C111 8 0 119 0 256s111 248 248 248 248-111 248-248S385 8 248 8zm0 96c48.6 0 88 39.4 88 88s-39.4 88-88 88-88-39.4-88-88 39.4-88 88-88zm0 344c-58.7 0-111.3-26.6-146.5-68.2 18.8-35.4 55.6-59.8 98.5-59.8 2.4 0 4.8.4 7.1 1.1 13 4.2 26.6 6.9 40.9 6.9 14.3 0 28-2.7 40.9-6.9 2.3-.7 4.7-1.1 7.1-1.1 42.9 0 79.7 24.4 98.5 59.8C359.3 421.4 306.7 448 248 448z"/></svg>
                </a>
            </div>
        </div>

        <?php if ($update_msg): ?>
            <div class="alert"><?php echo e($update_msg); ?></div>
        <?php endif; ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr style="text-align: center;">
                        <th>Nama Lengkap</th>
                        <th>Username / Email</th>
                        <th>Instansi</th>
                        <th>Event yang Diikuti</th>
                        <th>Role</th>
                        <th>Aksi</th>
                        <th>Hapus</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($user['fullname']); ?></strong><br>
                            <span style="font-size: 0.8rem; color: #888;"><?php echo htmlspecialchars($user['gender'] ?? '-'); ?></span>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($user['username']); ?><br>
                            <span style="font-size: 0.85rem; color: #666;"><?php echo htmlspecialchars($user['email'] ?? '-'); ?></span>
                        </td>
                        <td style="font-size: 0.9rem;"><?php echo htmlspecialchars($user['institution'] ?? '-'); ?></td>
                        <td>
                            <div class="event-list">
                                <?php echo htmlspecialchars($user['events_joined'] ?? 'Belum mengikuti event'); ?>
                            </div>
                        </td>
                        <td>
                            <span class="role-badge role-<?php echo e($user['role']); ?>">
                                <?php echo e($user['role']); ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" style="display: flex; gap: 5px;">
    <?php echo csrf_field(); ?>
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <select name="role" class="role-select">
                                    <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                                    <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                </select>
                                <button type="submit" name="update_role" class="btn btn-primary btn-mini">Update</button>
                            </form>
                        </td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun ini? Semua data terkait (partisipasi event & sertifikat) akan ikut terhapus dan tidak bisa dikembalikan.')">
    <?php echo csrf_field(); ?>
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" name="delete_user" class="btn btn-danger btn-mini" style="background-color: #dc3545; color: white;">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>
