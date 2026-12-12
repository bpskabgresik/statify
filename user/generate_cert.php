<?php
require_once '../config/config.php';

// Auth check
if (!isset($_SESSION['user_id'])) { 
    die("Akses ditolak. Silakan login terlebih dahulu."); 
}

$event_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$event_id || $event_id < 1) die("ID Event tidak valid.");

$user_id = $_SESSION['user_id'];

// Auto Register if requested
if (isset($_GET['auto_register']) && $_GET['auto_register'] == 1) {
    // Event harus ada & berstatus aktif sebelum pendaftaran otomatis
    $stmt_ev = $pdo->prepare("SELECT id FROM events WHERE id = ? AND status = 'active'");
    $stmt_ev->execute([$event_id]);
    $event_ok = (bool)$stmt_ev->fetch();

    // Check if already registered
    $stmt_check = $pdo->prepare("SELECT id FROM participants WHERE user_id = ? AND event_id = ?");
    $stmt_check->execute([$user_id, $event_id]);
    if ($event_ok && !$stmt_check->fetch()) {
        // Register
        $cert_code = make_cert_code();
        try {
            $stmt_ins = $pdo->prepare("INSERT INTO participants (user_id, event_id, certificate_code) VALUES (?, ?, ?)");
            $stmt_ins->execute([$user_id, $event_id, $cert_code]);
        } catch (Exception $e) {
            error_log('[Statify] auto_register: ' . $e->getMessage());
        }
    }
}

// Fetch Data
$sql = "
    SELECT p.*, e.title as event_title, e.event_date, e.status, u.fullname, e.event_number 
    FROM participants p
    JOIN events e ON p.event_id = e.id
    JOIN users u ON p.user_id = u.id
    WHERE p.event_id = ? AND p.user_id = ?
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$event_id, $user_id]);
$data = $stmt->fetch();

if (!$data) {
    die("Data peserta tidak ditemukan untuk event ini. pastikan Anda sudah terdaftar sebagai partisipan.");
}

// Ensure event is active
if ($data['status'] !== 'active') { // Changed from 'past' to 'active' based on user request
    if ($data['status'] === 'upcoming') {
        $msg = "Event belum dimulai. Sertifikat belum tersedia.";
    } else {
        $msg = "Event telah selesai. Batas waktu pencetakan sertifikat telah berakhir.";
    }
    
    echo "<script>
            alert('$msg');
            window.location.href = '../index.php';
          </script>";
    exit;
}

// Final Certificate Number Priority: Custom Event Number OR Default Generated Code
// Pejabat penandatangan aktif (diatur admin di panel "Kelola Pejabat BPS")
$official = get_active_official($pdo);
$sig_is_legacy = ($official['signature_path'] === OFFICIAL_DEFAULT_SIGNATURE);
$sig_style = $sig_is_legacy
    ? 'width: 250px; height: 200px; transform: translate(-25px)'
    : 'height: 130px; max-width: 260px; object-fit: contain; margin: -15px 0';

$cert_no = !empty($data['event_number']) ? $data['event_number'] : ($data['certificate_code'] ?? 'CERT-' . strtoupper(substr(hash('sha256', (string)$data['id']), 0, 8)));

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:ital,opsz,wght@0,18..144,300..900;1,18..144,300..900&display=swap" rel="stylesheet">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikat - <?php echo htmlspecialchars($data['fullname']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Montserrat:wght@700&display=swap" rel="stylesheet">
    <link rel="icon" href="../assets/img/logo1.png">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        :root {
            --blue-light: #4cc9f0;
            --blue-medium: #4361ee;
            --blue-dark: #3f37c9;
            --nav-blue: #0f2b46;
            --text-dark: #333;
        }

        @import url('https://fonts.googleapis.com/css2?family=Merriweather:ital,opsz,wght@0,18..144,300..900;1,18..144,300..900&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #e0e4e8;
            font-family: 'Inter', sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 2.5rem 0;
            overflow-x: hidden;
        }

        .cert-wrapper {
            width: 100%;
            overflow-x: auto;
            display: flex;
            justify-content: center;
            padding: 1.25rem;
        }


        /* Certificate Container: A4 Landscape Proportion */
        .certificate {
            width: 1123px; /* A4 Landscape at 96dpi */
            height: 794px;
            background: white;
            position: relative;
            overflow: hidden;
            box-shadow: 0 15px 45px rgba(0,0,0,12%);
            flex-shrink: 0;
            transform-origin: top center;
        }

        .cert-bg-watermark {
            position: absolute;
            top: 15%;
            left: 30%;
            width: auto;
            height: 70%;
            object-fit: cover;
            opacity: 0.2;
            z-index: 0;
            pointer-events: none;
        }


        /* Top Right Geometric Pattern - More elegant */
        .bg-pattern-top-right {
            position: absolute;
            top: -120px;
            right: -120px;
            width: 500px;
            height: 500px;
            background: #5d87ff;
            border-radius: 50%;
            z-index: 1;
        }

        .top-right-decor {
            position: absolute;
            top: 40px;
            right: 40px;
            display: grid;
            grid-template-columns: repeat(2, 60px);
            gap: 10px;
            z-index: 2;
        }

        /* Left Side Geometric Pattern */
        .pattern-grid {
            position: absolute;
            left: 0;
            top: 0;
            width: 200px;
            height: 100%;
            display: flex;
            flex-direction: column;
            z-index: 1;
        }

        .p-row { display: flex; height: 100px; }
        .p-cell { width: 100px; height: 100px; }
        
        .c-light { background: #4cc9f0; }
        .c-med-light { background: #5d87ff; }
        .c-primary { background: #4361ee; }
        .c-blue { background: #3b82f6; }
        .c-deep { background: #1a4a7a; }
        .c-dark { background: #0f2b46; }

        /* Header Logos */
        .cert-header {
            position: relative;
            z-index: 10;
            padding: 40px 60px 20px 5%;
            
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .logo-box { height: 70px; display: flex; align-items: center; }
        .logo-box img { height: auto; object-fit: cover; width: 100px;}
        .divider { width: 1px; height: 40px; background: #eee; }

        /* Main Content */
        .cert-content {
            position: relative;
            z-index: 10;
            padding-left: 260px;
            padding-top: 40px;
            color: var(--nav-blue);
        }

        .certDesc {
            position: absolute;
            z-index: 10;
            top: 180px; /* Fixed distance below the title block */
            left: 250px; /* Indented for better layout */
            color: var(--nav-blue);
            width: 750px;
            text-align: left;
        }

        .sertif.Decor1 {
            position: absolute;
            top: -2px;
            right: -10px;
            width: auto;
            height: auto;
        }

        .sertif.Decor2 {
            position: absolute;
            bottom: -10px;
            left: -10px;
            width: auto;
            height: 70%;
        }

        .title {
            font-family: 'Montserrat', sans-serif;
            font-size: 60px;
            font-weight: 700;
            margin-bottom: 0px;
            color: #1a4a7a;
            letter-spacing: 3px;
        }

        .contSer {
            position: absolute;
            top: 0px;
            left: 80px;
            z-index: 10;
            color: grey;
        }

        .cert-no {
            font-size: 20px;
            margin-bottom: 20px;
            color: grey;
        }

        .given-to {
            font-size: 24px;
            margin-bottom: 7px;
            color: grey;
        }

        .name {
            font-family: 'Merriweather', serif;
            font-size: 38px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #0056B3;
            letter-spacing: -0.5px;
        }

        .description {
            font-size: 20px;
            line-height: 1.6;
            max-width: 750px;
            color: #333;
        }

        .webinar-title {
            font-weight: 700;
            font-size: 22px;
            color: #000;
        }

        /* Footer / Signature */
        .cert-footer {
            position: absolute;
            bottom: 60px;
            right: 15%;
            text-align: center;
            z-index: 10;
            width: 400px;
        }

        .signer-title {
            font-size: 18px;
            color: #000;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .signature-box {
            position: relative;
            width: 320px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .stamp {
            position: absolute;
            width: 160px;
            left: -20px;
            top: -10px;
            opacity: 0.6;
            pointer-events: none;
            z-index: -1;
        }

        #stempel {
            position: absolute;
            width: 180px;
            left: -40px;
            top: -30px;
            z-index: -1;
            opacity: 0.8;
            pointer-events: none;
            mix-blend-mode: multiply; /* Optional: makes it look more like a stamp on paper */
        }

        .signature-text {
            height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Brush Script MT', cursive;
            font-size: 48px;
            color: #1a365d;
            opacity: 0.9;
            transform: rotate(-3deg);
        }

        .signer-name {
            font-size: 22px;
            font-weight: 700;
            border-bottom: 2px solid #000;
            padding-bottom: 2px;
            color: #000;
        }

        /* Controls */
        .controls {
            margin-top: 30px;
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
            font-size: 16px;
        }

        .btn-print { background: #1a4a7a; color: white; border: none; }
        .btn-print:hover { background: #0f2b46; transform: translateY(-2px); }

        .btn-back { background: white; color: #1a4a7a; border: 2px solid #1a4a7a; }
        .btn-back:hover { background: #f8f9fa; }
        
        .btn-download { background: #2e7d32; color: white; border: none; }
        .btn-download:hover { background: #1b5e20; transform: translateY(-2px); }

        @media screen and (max-width: 1150px) {
            .certificate {
                transform: scale(calc(var(--scale-factor, 1)));
            }
            .cert-wrapper {
                height: calc(850px * var(--scale-factor, 1));
                align-items: flex-start;
                overflow: hidden;
            }
        }

        @media screen and (max-width: 600px) {
            .cert-wrapper {
                height: calc(850px * var(--scale-factor, 1));
            }
        }
    </style>
</head>
<body>

<div class="cert-wrapper">
<div class="certificate" style="position: relative;">

    <!-- Main Background Watermark -->
    <img src="../assets/img/bgSertif.png" alt="" class="cert-bg-watermark">

    <!-- Background Patterns -->
    <img src="../assets/img/sertifDecor1.png" alt="" class="sertif Decor1">
    <img src="../assets/img/sertifDecor2.png" alt="" class="sertif Decor2">

    <!-- Header Logos -->
    <div class="cert-header">
        <div class="logo-box">
            <img src="../assets/img/logo3.png" alt="BPS Logo" class="img-fluid">
        </div>
        <div class="logo-box">
            <img src="../assets/img/logo1.png" alt="Pojok Statistik" class="img-fluid">
        </div>
        <div class="logo-box">
            <img src="../assets/img/logoUmg.png" alt="UMG Logo" class="img-fluid">
        </div>
    </div>

    <!-- Main Content -->
    <div class="cert-content">
        <div class="contSer" >
            <h1 class="title">Sertifikat</h1>
            <p class="cert-no">Nomor: <?php echo htmlspecialchars($cert_no); ?></p>
        </div>

        <div class="certDesc">
            <p class="given-to">diberikan kepada</p>
            <h2 class="name"><?php echo htmlspecialchars($data['fullname']); ?></h2>

            <div class="description">
                <p style="letter-spacing: 1px; width: 750px;">
                sebagai <strong>peserta</strong> Webinar <strong>STATIFY</strong> <span style="font-style: italic;">(Statistical Literacy For You)</span><br>
                <span class="webinar-title">"<?php echo htmlspecialchars($data['event_title']); ?>"</span><br>
                pada tanggal <?php echo date('d F Y', strtotime($data['event_date'])); ?><br>
                secara daring
                </p>
            </div>
        </div>
    </div>

    <!-- Signature Section -->
    <div class="cert-footer">
        <p class="signer-title"><?php echo e($official['position_title']); ?></p>
        <div class="signature-box">
            <!-- Simulated Stamp -->
            <img src="../assets/img/stempel.png" alt="Stempel" id="stempel" style="transform: translate(px)">
            
            <!-- Simulated Signature -->
            <div class="signature-text">
                <img src="../<?php echo e($official['signature_path']); ?>" alt="Tanda Tangan" style="<?php echo $sig_style; ?>">
            </div>

            <p class="signer-name"><?php echo e($official['full_name']); ?></p>
            <?php if (!empty($official['nip'])): ?>
            <p style="font-size: 14px; color: #000; margin-top: 4px;">NIP. <?php echo e($official['nip']); ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
</div>


<div class="controls">
    <button onclick="downloadImage()" class="btn btn-download" style="background-color: #0056B3; color: white; border: none;">Download Sertifikat</button>
    <a href="profile.php" class="btn btn-back">Kembali ke Profil</a>
</div>

<script>
    function updateScale() {
        const wrapper = document.querySelector('.cert-wrapper');
        const cert = document.querySelector('.certificate');
        const winWidth = window.innerWidth - 40;
        if (winWidth < 1123) {
            const scale = winWidth / 1123;
            document.documentElement.style.setProperty('--scale-factor', scale);
        } else {
            document.documentElement.style.setProperty('--scale-factor', '1');
        }
    }
    
    window.addEventListener('resize', updateScale);
    updateScale();

    function downloadImage() {
        const cert = document.querySelector('.certificate');
        const btn = document.querySelector('.btn-download');
        btn.textContent = 'Memproses...';
        btn.disabled = true;

        html2canvas(cert, {
            scale: 2, // Higher resolution
            useCORS: true,
            backgroundColor: '#ffffff'
        }).then(canvas => {
            const link = document.createElement('a');
            link.download = 'Sertifikat-<?php echo preg_replace("/[^a-zA-Z0-9]/", "_", $data['fullname']); ?>.jpg';
            link.href = canvas.toDataURL('image/jpeg', 0.9);
            link.click();
            
            btn.textContent = 'Download Gambar (JPG)';
            btn.disabled = false;
        }).catch(err => {
            console.error(err);
            alert('Gagal mengunduh gambar. Silakan coba lagi atau gunakan opsi PDF.');
            btn.textContent = 'Download Gambar (JPG)';
            btn.disabled = false;
        });
    }
</script>

</body>
</html>
