<?php
// config/upload.php
// ---------------------------------------------------------------------------
// Penyimpanan gambar upload yang aman.
//
// Pemeriksaan yang dilakukan:
//  1. Error upload PHP ditangani.
//  2. Ukuran file dibatasi.
//  3. Tipe file dicek dari ISI file (finfo), bukan dari nama / ekstensi.
//  4. Harus benar-benar gambar yang valid (getimagesize) & dimensi dibatasi.
//  5. Gambar DIGAMBAR ULANG dengan GD -> kode berbahaya yang disisipkan
//     di dalam file gambar (polyglot) ikut terbuang.
//  6. Nama file diganti acak -> tidak bisa menimpa file lain / menebak nama.
// ---------------------------------------------------------------------------

/**
 * @param array  $file       isi $_FILES['nama_field']
 * @param string $dir_abs    folder tujuan (path absolut di server)
 * @param string $public_dir path relatif yang disimpan di database, tanpa akhiran '/'
 *                           contoh: 'uploads/officials'
 * @param int    $max_bytes  batas ukuran file
 * @param bool   $force_png  true = selalu simpan sebagai PNG (menjaga transparansi tanda tangan)
 * @return array [bool $ok, string $pesan_error_atau_path_relatif]
 */
function save_uploaded_image(array $file, string $dir_abs, string $public_dir, int $max_bytes = 2097152, bool $force_png = false): array
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) {
        return [false, 'Tidak ada file yang dipilih.'];
    }
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        return [false, 'Ukuran file melebihi batas server.'];
    }
    if ($err !== UPLOAD_ERR_OK) {
        return [false, 'Upload gagal (kode ' . (int)$err . ').'];
    }
    if (!is_uploaded_file($file['tmp_name'] ?? '')) {
        return [false, 'File upload tidak valid.'];
    }
    if (($file['size'] ?? 0) > $max_bytes) {
        return [false, 'Ukuran file maksimal ' . round($max_bytes / 1048576, 1) . ' MB.'];
    }
    return save_image_file($file['tmp_name'], $dir_abs, $public_dir, $force_png);
}

/**
 * Bagian inti (dipisah supaya bisa diuji tanpa upload HTTP sungguhan).
 */
function save_image_file(string $tmp_path, string $dir_abs, string $public_dir, bool $force_png = false): array
{
    $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmp_path);
    if (!isset($allowed[$mime])) {
        return [false, 'Format file harus PNG, JPG, atau WEBP.'];
    }

    $info = @getimagesize($tmp_path);
    if ($info === false || $info[0] < 1 || $info[1] < 1) {
        return [false, 'File bukan gambar yang valid.'];
    }
    if ($info[0] > 4000 || $info[1] > 4000) {
        return [false, 'Dimensi gambar maksimal 4000 x 4000 piksel.'];
    }

    if (!is_dir($dir_abs) && !mkdir($dir_abs, 0755, true)) {
        return [false, 'Folder penyimpanan tidak dapat dibuat.'];
    }

    $ext  = $force_png ? 'png' : $allowed[$mime];
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = rtrim($dir_abs, '/\\') . DIRECTORY_SEPARATOR . $name;

    // Gambar ulang dengan GD (membuang data tersembunyi).
    if (function_exists('imagecreatefromstring')) {
        $img = @imagecreatefromstring((string)file_get_contents($tmp_path));
        if ($img === false) {
            return [false, 'Gambar rusak atau tidak dapat diproses.'];
        }
        $saved = false;
        if ($ext === 'png') {
            imagealphablending($img, false);
            imagesavealpha($img, true);
            $saved = imagepng($img, $dest, 6);
        } elseif ($ext === 'jpg') {
            $saved = imagejpeg($img, $dest, 90);
        } elseif ($ext === 'webp' && function_exists('imagewebp')) {
            imagealphablending($img, false);
            imagesavealpha($img, true);
            $saved = imagewebp($img, $dest, 90);
        }
        imagedestroy($img);
        if (!$saved) {
            return [false, 'Gagal menyimpan gambar.'];
        }
    } else {
        // GD tidak tersedia: simpan apa adanya (sudah lolos cek finfo + getimagesize)
        if (!copy($tmp_path, $dest)) {
            return [false, 'Gagal menyimpan gambar.'];
        }
    }

    @chmod($dest, 0644);
    return [true, trim($public_dir, '/') . '/' . $name];
}
