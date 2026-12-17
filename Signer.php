<?php
// config/signers.php
// ---------------------------------------------------------------------------
// Data penandatangan sertifikat BPS.
// Satu penandatangan berstatus "aktif" -> otomatis dipakai oleh sertifikat
// (user/generate_cert.php). Mengganti penandatangan aktif di panel admin langsung
// mengubah tanda tangan dan nama di semua sertifikat yang dibuat setelahnya.
// ---------------------------------------------------------------------------

const SIGNER_DEFAULT_NAME      = 'Bahrul Ulum S.Si., M.M.';
const SIGNER_DEFAULT_TITLE     = 'Plt Kepala BPS Kabupaten Gresik';
const SIGNER_DEFAULT_SIGNATURE = 'assets/img/ttd.png';
const SIGNER_UPLOAD_DIR        = 'uploads/signers';

/** Buat tabel bila belum ada, dan isi data awal (penandatangan lama) bila masih kosong. */
function ensure_signers_table(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS bps_signers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(150) NOT NULL,
        position_title VARCHAR(150) NOT NULL DEFAULT 'Plt Kepala BPS Kabupaten Gresik',
        nip VARCHAR(30) NULL,
        signature_path VARCHAR(255) NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $count = (int)$pdo->query('SELECT COUNT(*) FROM bps_signers')->fetchColumn();
    if ($count === 0) {
        // Data awal = penandatangan yang sebelumnya tertulis permanen di sertifikat,
        // sehingga tampilan sertifikat tidak berubah sampai admin menggantinya.
        $pdo->prepare('INSERT INTO bps_signers (full_name, position_title, signature_path, is_active) VALUES (?, ?, ?, 1)')
            ->execute([SIGNER_DEFAULT_NAME, SIGNER_DEFAULT_TITLE, SIGNER_DEFAULT_SIGNATURE]);
    }
}

/** Path tanda tangan hanya boleh berasal dari 2 lokasi tepercaya. */
function signer_signature_is_safe(string $path): bool
{
    if (strpos($path, '..') !== false || strpos($path, "\0") !== false) {
        return false;
    }
    return $path === SIGNER_DEFAULT_SIGNATURE
        || (bool)preg_match('#^' . preg_quote(SIGNER_UPLOAD_DIR, '#') . '/[a-f0-9]{32}\.(png|jpg|webp)$#', $path);
}

/** Pejabat aktif. Jika tabel/data bermasalah, kembali ke data awal (sertifikat tidak pernah kosong). */
function get_active_official(PDO $pdo): array
{
    $fallback = [
        'id' => 0,
        'full_name' => SIGNER_DEFAULT_NAME,
        'position_title' => SIGNER_DEFAULT_TITLE,
        'nip' => null,
        'signature_path' => SIGNER_DEFAULT_SIGNATURE,
        'is_active' => 1,
    ];
    try {
        ensure_signers_table($pdo);
        $row = $pdo->query('SELECT * FROM bps_signers WHERE is_active = 1 ORDER BY id DESC LIMIT 1')->fetch();
        if (!$row || !signer_signature_is_safe((string)$row['signature_path'])) {
            return $fallback;
        }
        return $row;
    } catch (Throwable $e) {
        error_log('[Statify] get_active_signer: ' . $e->getMessage());
        return $fallback;
    }
}

/** Hapus file tanda tangan dari disk, hanya jika berada di folder upload penandatangan. */
function delete_signer_signature_file(string $path): void
{
    if (strpos($path, SIGNER_UPLOAD_DIR . '/') === 0 && signer_signature_is_safe($path)) {
        $abs = APP_ROOT . '/' . $path;
        if (is_file($abs)) {
            @unlink($abs);
        }
    }
}
