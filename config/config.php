<?php
// config/config.php
// ---------------------------------------------------------------------------
// Konfigurasi utama Statify.
// Rahasia (password database, dll) TIDAK boleh ditulis di sini.
// Semuanya dibaca dari file .env (lihat .env.example).
// ---------------------------------------------------------------------------

define('APP_ROOT', dirname(__DIR__));

/* ---------------------------------------------------------------------------
 * 1. Pembaca file .env (sederhana, tanpa library tambahan)
 *    Urutan pencarian:
 *      a) satu folder DI ATAS folder proyek  (paling aman, di luar public_html)
 *      b) di dalam folder proyek             (tetap diblokir oleh .htaccess)
 * ------------------------------------------------------------------------- */
function load_env(): bool
{
    $candidates = [dirname(APP_ROOT) . '/.env', APP_ROOT . '/.env'];
    foreach ($candidates as $file) {
        if (!is_file($file) || !is_readable($file)) {
            continue;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key   = trim($key);
            $value = trim($value);
            // Buang tanda kutip pembungkus: "abc" atau 'abc'
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
                $value = substr($value, 1, -1);
            }
            $_ENV[$key] = $value;
        }
        return true;
    }
    return false;
}

function env(string $key, $default = null)
{
    return $_ENV[$key] ?? $default;
}

if (!load_env()) {
    http_response_code(500);
    error_log('[Statify] File .env tidak ditemukan.');
    die('Konfigurasi aplikasi belum lengkap. Salin file .env.example menjadi .env lalu isi nilainya.');
}

/* ---------------------------------------------------------------------------
 * 2. Mode aplikasi & penanganan error
 *    Di produksi, detail error TIDAK ditampilkan ke pengunjung (hanya dicatat).
 * ------------------------------------------------------------------------- */
define('APP_DEBUG', filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

/* ---------------------------------------------------------------------------
 * 3. Koneksi database (PDO, prepared statement asli)
 * ------------------------------------------------------------------------- */
try {
    $pdo = new PDO(
        'mysql:host=' . env('DB_HOST', 'localhost') . ';dbname=' . env('DB_NAME', '') . ';charset=utf8mb4',
        env('DB_USER', ''),
        env('DB_PASS', ''),
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log('[Statify] Koneksi database gagal: ' . $e->getMessage());
    http_response_code(500);
    die(APP_DEBUG ? 'Connection failed: ' . $e->getMessage() : 'Layanan sedang bermasalah. Silakan coba beberapa saat lagi.');
}

/* ---------------------------------------------------------------------------
 * 4. Sesi yang aman
 * ------------------------------------------------------------------------- */
$is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $is_https,
        'httponly' => true,       // JavaScript tidak bisa membaca cookie sesi
        'samesite' => 'Lax',      // mengurangi risiko CSRF lintas situs
    ]);
    session_name('STATIFYSESSID');
    session_start();
}

// Sesi otomatis berakhir bila tidak aktif 2 jam
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > 7200) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

/* ---------------------------------------------------------------------------
 * 5. Header keamanan HTTP
 * ------------------------------------------------------------------------- */
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if ($is_https) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

/* ---------------------------------------------------------------------------
 * 6. Fungsi bantu umum
 * ------------------------------------------------------------------------- */
function base_url($path = '')
{
    return $path;
}

/** Escape output HTML (singkatan htmlspecialchars). */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Kode sertifikat acak yang tidak mudah ditebak. */
function make_cert_code(): string
{
    return 'CERT-' . date('ymd') . '-' . random_int(100000, 999999);
}

/* ---------------------------------------------------------------------------
 * 7. Perlindungan CSRF
 *    - Formulir POST : taruh <?php echo csrf_field(); ?> di dalam <form>
 *    - Tautan aksi   : tambahkan &csrf_token=<?php echo e(csrf_token()); ?>
 * ------------------------------------------------------------------------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $sent): bool
{
    return is_string($sent) && $sent !== '' && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $sent);
}

/** Hentikan permintaan jika token CSRF (POST) salah. */
function csrf_require_post(): void
{
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(419);
        die('Sesi formulir tidak valid atau sudah kedaluwarsa. Silakan kembali, muat ulang halaman, lalu coba lagi.');
    }
}

/** Hentikan permintaan jika token CSRF (GET) salah. */
function csrf_require_get(): void
{
    if (!csrf_valid($_GET['csrf_token'] ?? null)) {
        http_response_code(419);
        die('Tautan aksi tidak valid atau sudah kedaluwarsa. Silakan kembali dan muat ulang halaman.');
    }
}

/* ---------------------------------------------------------------------------
 * 8. Pemeriksaan hak akses
 * ------------------------------------------------------------------------- */
function require_login(string $redirect = '../auth/login.php'): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . $redirect);
        exit;
    }
}

/**
 * Hanya admin. Peran dicek ulang ke database setiap permintaan, jadi admin
 * yang diturunkan perannya langsung kehilangan akses tanpa menunggu logout.
 */
function require_admin(bool $plain = false): void
{
    global $pdo;
    $role = false;
    if (!empty($_SESSION['user_id'])) {
        $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $role = $stmt->fetchColumn();
    }
    if ($role !== 'admin') {
        if ($plain) {                       // untuk endpoint AJAX / unduhan
            http_response_code(403);
            die('Akses ditolak.');
        }
        $_SESSION = [];
        header('Location: ../auth/login.php');
        exit;
    }
    $_SESSION['role'] = 'admin';
}

/* ---------------------------------------------------------------------------
 * 9. Pembatasan percobaan login (anti brute-force)
 * ------------------------------------------------------------------------- */
function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

function login_ensure_table(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        username VARCHAR(100) NOT NULL,
        attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ip_time (ip, attempted_at),
        INDEX idx_user_time (username, attempted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/** Terkunci bila >=10 gagal dari satu IP atau >=5 gagal untuk satu username dalam 15 menit. */
function login_is_locked(PDO $pdo, string $username): bool
{
    login_ensure_table($pdo);
    $pdo->exec("DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)");
    $stmt = $pdo->prepare("SELECT
        SUM(ip = ?) AS by_ip,
        SUM(username = ?) AS by_user
        FROM login_attempts WHERE attempted_at > (NOW() - INTERVAL 15 MINUTE)");
    $stmt->execute([client_ip(), $username]);
    $row = $stmt->fetch();
    return ((int)($row['by_ip'] ?? 0) >= 10) || ((int)($row['by_user'] ?? 0) >= 5);
}

function login_record_failure(PDO $pdo, string $username): void
{
    login_ensure_table($pdo);
    $pdo->prepare('INSERT INTO login_attempts (ip, username) VALUES (?, ?)')
        ->execute([client_ip(), substr($username, 0, 100)]);
}

function login_clear_failures(PDO $pdo, string $username): void
{
    $pdo->prepare('DELETE FROM login_attempts WHERE username = ? OR ip = ?')
        ->execute([$username, client_ip()]);
}

/* ---------------------------------------------------------------------------
 * 10. Pemuat helper tambahan (upload aman & data pejabat BPS)
 * ------------------------------------------------------------------------- */
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/officials.php';
