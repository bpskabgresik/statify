<?php
require_once '../config/config.php';

// Hanya admin (peran dicek ulang ke database)
require_admin();
ensure_signers_table($pdo);

// ---------------------------------------------------------------------------
// Pesan singkat (flash) setelah aksi, supaya refresh halaman tidak mengulang aksi
// ---------------------------------------------------------------------------
function flash_set(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function redirect_back(): void
{
    header('Location: manage_signers.php');
    exit;
}

/** Validasi kolom teks penandatangan. Mengembalikan pesan error atau null jika valid. */
function validate_signer_fields(string $name, string $title, string $nip): ?string
{
    if (!preg_match('/^[\p{L}\p{N} .,\'\-]{3,150}$/u', $name)) {
        return 'Nama penandatangan 3-150 karakter (huruf, angka, spasi, titik, koma, tanda hubung).';
    }
    if (!preg_match('/^[\p{L}\p{N} .,\'\-\/()]{3,150}$/u', $title)) {
        return 'Jabatan 3-150 karakter, tidak boleh memuat simbol khusus.';
    }
    if ($nip !== '' && !preg_match('/^[0-9 ]{8,30}$/', $nip)) {
        return 'NIP hanya boleh angka dan spasi (8-30 karakter), atau dikosongkan.';
    }
    return null;
}

// ---------------------------------------------------------------------------
// Proses aksi (semua lewat POST + token CSRF)
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_post();
    $action = $_POST['action'] ?? '';
    $sig_dir_abs = APP_ROOT . '/' . SIGNER_UPLOAD_DIR;

    try {
        if ($action === 'add') {
            $name  = trim($_POST['full_name'] ?? '');
            $title = trim($_POST['position_title'] ?? '');
            $nip   = trim($_POST['nip'] ?? '');

            if ($msg = validate_signer_fields($name, $title, $nip)) {
                flash_set('error', $msg);
                redirect_back();
            }
            [$ok, $result] = save_uploaded_image($_FILES['signature'] ?? [], $sig_dir_abs, SIGNER_UPLOAD_DIR, 2097152, true);
            if (!$ok) {
                flash_set('error', 'Tanda tangan: ' . $result);
                redirect_back();
            }

            $activate = !empty($_POST['make_active']);
            $has_active = (int)$pdo->query('SELECT COUNT(*) FROM bps_signers WHERE is_active = 1')->fetchColumn() > 0;

            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO bps_signers (full_name, position_title, nip, signature_path, is_active) VALUES (?, ?, ?, ?, 0)')
                ->execute([$name, $title, $nip !== '' ? $nip : null, $result]);
            $new_id = (int)$pdo->lastInsertId();
            if ($activate || !$has_active) {
                $pdo->exec('UPDATE bps_signers SET is_active = 0');
                $pdo->prepare('UPDATE bps_signers SET is_active = 1 WHERE id = ?')->execute([$new_id]);
            }
            $pdo->commit();
            flash_set('success', 'Penandatangan berhasil ditambahkan' . (($activate || !$has_active) ? ' dan dijadikan penandatangan aktif.' : '.'));

        } elseif ($action === 'update') {
            $id    = (int)($_POST['id'] ?? 0);
            $name  = trim($_POST['full_name'] ?? '');
            $title = trim($_POST['position_title'] ?? '');
            $nip   = trim($_POST['nip'] ?? '');

            $stmt = $pdo->prepare('SELECT * FROM bps_signers WHERE id = ?');
            $stmt->execute([$id]);
            $current = $stmt->fetch();
            if (!$current) {
                flash_set('error', 'Data penandatangan tidak ditemukan.');
                redirect_back();
            }
            if ($msg = validate_signer_fields($name, $title, $nip)) {
                flash_set('error', $msg);
                redirect_back();
            }

            $new_sig = $current['signature_path'];
            $replaced = false;
            $has_file = isset($_FILES['signature']) && ($_FILES['signature']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if ($has_file) {
                [$ok, $result] = save_uploaded_image($_FILES['signature'], $sig_dir_abs, SIGNER_UPLOAD_DIR, 2097152, true);
                if (!$ok) {
                    flash_set('error', 'Tanda tangan: ' . $result);
                    redirect_back();
                }
                $new_sig = $result;
                $replaced = true;
            }

            $pdo->prepare('UPDATE bps_signers SET full_name = ?, position_title = ?, nip = ?, signature_path = ? WHERE id = ?')
                ->execute([$name, $title, $nip !== '' ? $nip : null, $new_sig, $id]);
            if ($replaced) {
                delete_signer_signature_file($current['signature_path']); // hapus file lama
            }
            flash_set('success', 'Data penandatangan berhasil diperbarui.');

        } elseif ($action === 'activate') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT id FROM bps_signers WHERE id = ?');
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                flash_set('error', 'Data penandatangan tidak ditemukan.');
                redirect_back();
            }
            $pdo->beginTransaction();
            $pdo->exec('UPDATE bps_signers SET is_active = 0');
            $pdo->prepare('UPDATE bps_signers SET is_active = 1 WHERE id = ?')->execute([$id]);
            $pdo->commit();
            flash_set('success', 'Penandatangan sertifikat berhasil diganti. Sertifikat berikutnya otomatis memakai pejabat ini.');

        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM bps_signers WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) {
                flash_set('error', 'Data penandatangan tidak ditemukan.');
            } elseif ((int)$row['is_active'] === 1) {
                flash_set('error', 'Penandatangan aktif tidak dapat dihapus. Aktifkan penandatangan lain terlebih dahulu.');
            } else {
                $pdo->prepare('DELETE FROM bps_signers WHERE id = ?')->execute([$id]);
                delete_signer_signature_file($row['signature_path']);
                flash_set('success', 'Penandatangan berhasil dihapus.');
            }
        } else {
            flash_set('error', 'Aksi tidak dikenal.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[Statify] manage_signers: ' . $e->getMessage());
        flash_set('error', 'Terjadi kesalahan sistem. Silakan coba lagi.');
    }
    redirect_back();
}

// ---------------------------------------------------------------------------
// Data untuk tampilan
// ---------------------------------------------------------------------------
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$signers = $pdo->query('SELECT * FROM bps_signers ORDER BY is_active DESC, id DESC')->fetchAll();
$active = null;
foreach ($signers as $s) {
    if ((int)$s['is_active'] === 1) { $active = $s; break; }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Penandatangan BPS - Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/img/logo1.png">
    <style>
        .off-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px; }
        @media (max-width: 1000px) { .off-grid { grid-template-columns: 1fr; } }
        .off-card { background: #fff; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,.05); padding: 22px; }
        .off-card h3 { color: var(--dark-blue, #0f2b46); margin-bottom: 6px; }
        .off-card .hint { color: #777; font-size: .85rem; margin-bottom: 16px; line-height: 1.5; }
        .off-field { margin-bottom: 14px; }
        .off-field label { display: block; font-weight: 600; font-size: .9rem; margin-bottom: 5px; color: #333; }
        .off-field input[type=text], .off-field input[type=file] {
            width: 100%; padding: 9px 11px; border: 1px solid #cfd6de; border-radius: 6px; font-size: .95rem; box-sizing: border-box; background: #fff;
        }
        .off-field small { color: #888; display: block; margin-top: 4px; font-size: .78rem; }
        .off-check { display: flex; align-items: center; gap: 8px; font-size: .9rem; margin-bottom: 16px; }
        .off-btn { border: none; border-radius: 6px; padding: 9px 18px; font-weight: 600; cursor: pointer; font-size: .9rem; }
        .off-btn.primary { background: var(--primary-color, #0056B3); color: #fff; }
        .off-btn.success { background: #28a745; color: #fff; }
        .off-btn.danger  { background: #fff; color: #dc3545; border: 1px solid #dc3545; }
        .off-btn.ghost   { background: #fff; color: #0056B3; border: 1px solid #0056B3; }
        .off-alert { padding: 12px 16px; border-radius: 8px; margin-top: 15px; font-size: .92rem; }
        .off-alert.success { background: #e8f6ec; color: #1e6b34; border: 1px solid #b7e1c3; }
        .off-alert.error   { background: #fdecea; color: #a32218; border: 1px solid #f5c2bd; }

        /* Pratinjau blok tanda tangan sertifikat */
        .sig-preview { border: 1px dashed #b8c2cc; border-radius: 10px; padding: 18px 10px; text-align: center; background: #fafbfc; }
        .sig-preview .sp-title { font-weight: 600; font-size: .95rem; color: #000; }
        .sig-preview img { height: 110px; max-width: 260px; object-fit: contain; display: block; margin: 6px auto; }
        .sig-preview .sp-name { display: inline-block; font-weight: 700; border-bottom: 2px solid #000; padding-bottom: 2px; color: #000; }
        .sig-preview .sp-nip { font-size: .8rem; color: #444; margin-top: 4px; }

        .off-list { margin-top: 20px; display: grid; gap: 14px; }
        .off-item { display: grid; grid-template-columns: 150px 1fr auto; gap: 18px; align-items: center; background: #fff; border-radius: 10px; padding: 16px; box-shadow: 0 4px 15px rgba(0,0,0,.05); border: 2px solid transparent; }
        .off-item.is-active { border-color: #28a745; }
        @media (max-width: 700px) { .off-item { grid-template-columns: 1fr; } }
        .off-item .thumb { background: #f1f3f5; border-radius: 8px; height: 90px; display: flex; align-items: center; justify-content: center; }
        .off-item .thumb img { max-width: 100%; max-height: 90px; object-fit: contain; }
        .off-item h4 { margin: 0 0 2px; color: #0f2b46; }
        .off-item .meta { color: #666; font-size: .85rem; }
        .badge-active { display: inline-block; background: #28a745; color: #fff; font-size: .72rem; padding: 2px 9px; border-radius: 20px; margin-left: 8px; vertical-align: middle; }
        .off-actions { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
        .off-actions form { margin: 0; }
        details.off-edit { grid-column: 1 / -1; border-top: 1px solid #eee; padding-top: 12px; }
        details.off-edit summary { cursor: pointer; color: #0056B3; font-weight: 600; font-size: .9rem; }
        details.off-edit .edit-body { margin-top: 14px; max-width: 520px; }
    </style>
</head>
<body>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="dashboard-header">
            <div class="welcome-text">
                <h2>Kelola <span>Penandatangan BPS</span></h2>
                <p style="color:#333;">Atur nama dan tanda tangan penandatangan yang menandatangani sertifikat. Perubahan langsung dipakai pada pembuatan sertifikat otomatis.</p>
            </div>
            <div class="user-profile">
                <a href="admin_profile.php" class="admin-profile-link" title="Admin Profile">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 496 512"><path d="M248 8C111 8 0 119 0 256s111 248 248 248 248-111 248-248S385 8 248 8zm0 96c48.6 0 88 39.4 88 88s-39.4 88-88 88-88-39.4-88-88 39.4-88 88-88zm0 344c-58.7 0-111.3-26.6-146.5-68.2 18.8-35.4 55.6-59. eight:79.7; padding: .5rem .75rem; border: none; border-radius: .25rem; cursor: pointer; }
        .off-btn:hover { background: #0056B3; }
        .off-btn.primary { background: #007bff; }
        .off-btn.primary:hover { background: #0056B3; }
    </style>
</head>
<body>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
                </a>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="off-alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>"><?php echo e($flash['msg']); ?></div>
        <?php endif; ?>

        <div class="off-grid">
            <!-- Form tambah pejabat -->
            <section class="off-card">
                <h3>Tambah Penandatangan Baru</h3>
                <p class="hint">Unggah tanda tangan berformat PNG dengan latar transparan agar menyatu dengan sertifikat. Maks. 2 MB.</p>
                <form method="POST" enctype="multipart/form-data" autocomplete="off">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="add">
                    <div class="off-field">
                        <label for="a_name">Nama Lengkap (beserta gelar)</label>
                        <input type="text" id="a_name" name="full_name" maxlength="150" required placeholder="Contoh: Bahrul Ulum S.Si., M.M.">
                    </div>
                    <div class="off-field">
                        <label for="a_title">Jabatan</label>
                        <input type="text" id="a_title" name="position_title" maxlength="150" required value="Kepala BPS Kabupaten Gresik">
                    </div>
                    <div class="off-field">
                        <label for="a_nip">NIP (opsional)</label>
                        <input type="text" id="a_nip" name="nip" maxlength="30" inputmode="numeric" placeholder="Jika diisi, tampil di bawah nama">
                    </div>
                    <div class="off-field">
                        <label for="a_sig">File Tanda Tangan</label>
                        <input type="file" id="a_sig" name="signature" accept="image/png,image/jpeg,image/webp" required>
                        <small>Format: PNG / JPG / WEBP.</small>
                    </div>
                    <label class="off-check"><input type="checkbox" name="make_active" value="1" checked> Jadikan penandatangan aktif sekarang</label>
                    <button type="submit" class="off-btn primary">Simpan Pejabat</button>
                </form>
            </section>

            <!-- Pratinjau pejabat aktif -->
            <section class="off-card">
                <h3>Pratinjau Penandatangan Aktif</h3>
                <p class="hint">Seperti inilah blok tanda tangan yang muncul di sertifikat peserta.</p>
                <?php if ($active && signer_signature_is_safe($active['signature_path'])): ?>
                    <div class="sig-preview">
                        <div class="sp-title"><?php echo e($active['position_title']); ?></div>
                        <img src="../<?php echo e($active['signature_path']); ?>" alt="Tanda tangan">
                        <div class="sp-name"><?php echo e($active['full_name']); ?></div>
                        <?php if (!empty($active['nip'])): ?>
                            <div class="sp-nip">NIP. <?php echo e($active['nip']); ?></div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="off-alert error">Belum ada pejabat aktif. Sertifikat memakai data bawaan.</div>
                <?php endif; ?>
            </section>
        </div>

        <h3 style="margin-top:28px; color:#0f2b46;">Daftar Pejabat</h3>
        <div class="off-list">
            <?php foreach ($signers as $s): $is_active = (int)$s['is_active'] === 1; ?>
                <div class="off-item <?php echo $is_active ? 'is-active' : ''; ?>">
                    <div class="thumb">
                        <?php if (signer_signature_is_safe($s['signature_path'])): ?>
                            <img src="../<?php echo e($s['signature_path']); ?>" alt="Tanda tangan <?php echo e($s['full_name']); ?>">
                        <?php else: ?>
                            <span style="color:#aaa;font-size:.8rem;">Tidak ada gambar</span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h4><?php echo e($s['full_name']); ?><?php if ($is_active): ?><span class="badge-active">Aktif</span><?php endif; ?></h4>
                        <div class="meta"><?php echo e($s['position_title']); ?></div>
                        <?php if (!empty($s['nip'])): ?><div class="meta">NIP. <?php echo e($s['nip']); ?></div><?php endif; ?>
                    </div>
                    <div class="off-actions">
                        <?php if (!$is_active): ?>
                            <form method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="activate">
                                <input type="hidden" name="id" value="<?php echo (int)$s['id']; ?>">
                                <button type="submit" class="off-btn success" onclick="return confirm('Jadikan pejabat ini penandatangan sertifikat?')">Jadikan Aktif</button>
                            </form>
                            <form method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int)$s['id']; ?>">
                                <button type="submit" class="off-btn danger" onclick="return confirm('Hapus penandatangan ini beserta file tanda tangannya?')">Hapus</button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <details class="off-edit">
                        <summary>Ubah data</summary>
                        <div class="edit-body">
                            <form method="POST" enctype="multipart/form-data" autocomplete="off">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?php echo (int)$s['id']; ?>">
                                <div class="off-field">
                                    <label>Nama Lengkap</label>
                                    <input type="text" name="full_name" maxlength="150" required value="<?php echo e($s['full_name']); ?>">
                                </div>
                                <div class="off-field">
                                    <label>Jabatan</label>
                                    <input type="text" name="position_title" maxlength="150" required value="<?php echo e($s['position_title']); ?>">
                                </div>
                                <div class="off-field">
                                    <label>NIP (opsional)</label>
                                    <input type="text" name="nip" maxlength="30" inputmode="numeric" value="<?php echo e($s['nip']); ?>">
                                </div>
                                <div class="off-field">
                                    <label>Ganti Tanda Tangan (kosongkan jika tidak diganti)</label>
                                    <input type="file" name="signature" accept="image/png,image/jpeg,image/webp">
                                </div>
                                <button type="submit" class="off-btn primary">Simpan Perubahan</button>
                            </form>
                        </div>
                    </details>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>
