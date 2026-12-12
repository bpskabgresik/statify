<?php
require_once '../config/config.php';

$event_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$event_id) { header("Location: ../index.php"); exit; }

// Fetch Event Details
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event) { die("Event tidak ditemukan."); }

// Check Status
if ($event['status'] === 'upcoming') {
    echo "<script>alert('Event belum dimulai. Daftar hadir belum dibuka.'); window.location.href='../index.php';</script>";
    exit;
}
if ($event['status'] === 'past') {
    echo "<script>alert('Event telah selesai. Daftar hadir sudah ditutup.'); window.location.href='../index.php';</script>";
    exit;
}

// Fetch Global Form Fields
$stmt_fields = $pdo->prepare("SELECT * FROM form_fields WHERE event_id IS NULL AND form_type = 'attendance' ORDER BY order_position ASC");
$stmt_fields->execute();
$form_fields = $stmt_fields->fetchAll();

$show_prompt = false;

// Pre-fetch Data for Logged-in User
$user_data = [];
if (isset($_SESSION['user_id'])) {
    $stmt_u = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt_u->execute([$_SESSION['user_id']]);
    $user_data = $stmt_u->fetch() ?: [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_post();
    $user_id = $_SESSION['user_id'] ?? null;
    
    try {
        $pdo->beginTransaction();
        
       // Insert Attendance Record
    $stmt = $pdo->prepare("INSERT INTO attendance (event_id, user_id) VALUES (?, ?)");
    $stmt->execute([$event_id, $user_id]);
    $attendance_id = $pdo->lastInsertId();
    
    // Analyze Submitted Data for "Smart Claim"
    $detected_email = null;
    $detected_phone = null; // We treat this as potential username/identifier
    $detected_name = null;
    $detected_institution = null;

    if ($user_id) {
        // User loaded
        $stmt_u = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt_u->execute([$user_id]);
        $u_data = $stmt_u->fetch();
        if ($u_data) {
             $detected_email = $u_data['email'];
             $detected_name = $u_data['fullname'];
        }
    }

    // Save Details and detect fields
    $stmt_detail = $pdo->prepare("INSERT INTO attendance_details (attendance_id, form_field_id, field_value) VALUES (?, ?, ?)");
    
    foreach ($form_fields as $field) {
        $fid = $field['id'];
        $val = $_POST['field_' . $fid] ?? ''; // Original form field naming
        $stmt_detail->execute([$attendance_id, $fid, $val]);

        // Heuristic to detect fields
        $label = strtolower($field['field_label']);
        $field_type = $field['field_type'];
        $trimmed_val = trim($val);
        
        if (empty($detected_email) && (strpos($label, 'email') !== false || $field_type == 'email')) {
            $detected_email = $trimmed_val;
        }
        if (empty($detected_phone) && (strpos($label, 'hp') !== false || strpos($label, 'wa') !== false || strpos($label, 'phone') !== false)) {
            $detected_phone = $trimmed_val;
        }
        if (empty($detected_name) && (strpos($label, 'nama') !== false && strpos($label, 'instansi') === false)) {
            $detected_name = $trimmed_val;
        }
        if (empty($detected_institution) && (strpos($label, 'instansi') !== false || strpos($label, 'institusi') !== false)) {
            $detected_institution = $trimmed_val;
        }
    }
    
    // Check if Email or Phone (as username?) exists in DB
    $is_registered = false;
    if ($detected_email || $detected_phone) {
        $check_sql = "SELECT id, username FROM users WHERE email = :email";
        $params = [':email' => $detected_email];
        
        if ($detected_phone) {
            $check_sql .= " OR username = :phone";
            $params[':phone'] = $detected_phone;
        }
        
        $stmt_check = $pdo->prepare($check_sql);
        $stmt_check->execute($params);
        if ($found_user = $stmt_check->fetch()) {
            $is_registered = true;
        }
    }
    
    // Store in Session for Smart Claim
    $_SESSION['attendance_smart_claim'] = [
        'event_id' => $event_id,
        'fullname' => $detected_name,
        'email'    => $detected_email,
        'phone'    => $detected_phone,
        'institution' => $detected_institution,
        'is_registered' => $is_registered,
        'found_username' => $is_registered && isset($found_user['username']) ? $found_user['username'] : null
    ];

    $success = true; // Trigger modal
        
        $pdo->commit();
        $show_prompt = true;
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[Statify] attendance: ' . $e->getMessage());
        $error = "Terjadi kesalahan. Silakan coba lagi.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Hadir - <?php echo htmlspecialchars($event['title']); ?></title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/img/logo1.png">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --primary-color: #2b95e3;
            --text-color: #333;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f7f6;
            color: var(--text-color);
            margin: 0;
            padding: 40px 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .form-container {
            width: 100%;
            max-width: 550px;
            padding: 40px;
            border-radius: 20px;
            background: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08); /* More refined shadow */
            margin: 0 auto;
            position: relative;
            overflow: hidden;
        }

        /* Top Accent Line */
        .form-container::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 5px;
            background: var(--primary-gradient);
        }

        .header-section {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-img {
            height: 60px;
            width: auto;
            margin-bottom: 20px;
        }

        h2 { 
            font-weight: 700; 
            color: #1a2b3c; 
            margin: 0 0 5px 0; 
            font-size: 1.8rem;
        }
        
        h3 { 
            font-weight: 500; 
            font-size: 1rem; 
            color: #666 !important; 
            margin: 0 !important;
            opacity: 0.9;
        }

        .form-group { margin-bottom: 20px; }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 500; 
            color: #444; 
            font-size: 0.9rem;
            text-align: left;
        }
        
        .form-group input, 
        .form-group textarea, 
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            font-family: inherit;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: #fdfdfd;
            box-sizing: border-box; /* Fix width overlap */
        }

        .form-group input:focus, 
        .form-group textarea:focus, 
        .form-group select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(43, 149, 227, 0.1);
            outline: none;
            background: white;
        }

        .btn-primary {
            background: #2b95e3;
            background: linear-gradient(to right, #2b95e3, #2575bf);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(43, 149, 227, 0.3);
            transition: transform 0.2s, box-shadow 0.2s;
            text-transform: uppercase;
            letter-spacing: 1px;
            width: 100%;
            display: block;
            text-align: center;
            text-decoration: none;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(43, 149, 227, 0.4);
            color: white;
        }

        .btn-outline {
            background: transparent;
            border: 1px solid #ccc;
            color: #666;
            padding: 15px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-transform: uppercase;
            letter-spacing: 1px;
            width: 100%;
            display: block;
            text-align: center;
            text-decoration: none;
        }

        .btn-outline:hover {
            background: #f4f7f6;
            border-color: #bbb;
            color: #333;
        }

        /* Modal Styling */
        .modal {
            position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%;
            background-color: rgba(0,0,0,0.5); backdrop-filter: blur(5px);
            display: flex; align-items: center; justify-content: center;
        }
        .modal-content {
            background-color: #fefefe;
            padding: 30px;
            border: none;
            border-radius: 15px;
            width: 90%;
            max-width: 400px;
            margin: auto;
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        /* Responsive */
        @media (max-width: 480px) {
            body {
                padding: 0;
                background: white;
                align-items: flex-start;
            }
            
            .form-container {
                box-shadow: none;
                padding: 30px 20px;
                border-radius: 0;
            }
            .form-container::before { display: none; }
        }
    </style>
</head>
<body>
    <div class="form-container">
        <?php if (!$show_prompt): ?>
        <a href="../index.php" style="display:inline-block; margin-bottom:15px; text-decoration:none; color:#777; font-size:0.9rem;">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
        <?php endif; ?>
        
        <!-- Header with Logo -->

        <?php if ($show_prompt): ?>
            
            <div id="thankYouModal" class="modal" style="display:<?php echo $success ? 'block' : 'none'; ?>;">
                <div class="modal-content" style="text-align: center;">
                    <div style="font-size: 3rem; color: #2ecc71; margin-bottom: 10px;">
                         <i class="fas fa-check-circle" style="font-style: normal;"></i>
                    </div>
                    <h3 style="color:#333 !important; font-size:1.5rem !important; margin-bottom:10px !important;">Terima Kasih!</h3>
                    <p style="color:#666; margin-bottom:20px;">Data kehadiran Anda telah tersimpan.</p>
                    
                    <p style="margin-bottom: 20px; font-weight: 600; color: var(--dark-blue);">Apakah Anda ingin mencetak sertifikat?</p>
            
            <div style="display: flex; gap: 10px; justify-content: center; flex-direction: column;">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="generate_cert.php?id=<?php echo $event_id; ?>&auto_register=1" class="btn-primary">Ya, Cetak Sertifikat</a>
                <?php else: ?>
                    <?php 
                        $smart_data = $_SESSION['attendance_smart_claim'] ?? [];
                        $is_reg = $smart_data['is_registered'] ?? false;
                        
                        if ($is_reg) {
                            // Link to Login with return param
                            $link = "../auth/login.php?event_id=$event_id&action=claim_cert";
                            $msg = "Akun Anda terdaftar. Silahkan Login.";
                        } else {
                            // Link to Register with session data usage
                            $link = "register.php?event_id=$event_id&from_attendance=1";
                            $msg = "Ya, Cetak Sertifikat";
                        }
                    ?>
                    <div>
                        <?php if ($is_reg): ?>
                            <small style="display:block; color:#e67e22; margin-bottom:5px;">Email/HP Anda sudah terdaftar.</small>
                            <a href="<?php echo $link; ?>" class="btn-primary">Login untuk Cetak</a>
                        <?php else: ?>
                            <a href="<?php echo $link; ?>" class="btn-primary">Ya, Cetak Sertifikat</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <button onclick="showThankYou()" class="btn-outline" style="margin-top: 10px;">Tidak, Kembali</button>
            </div>
        </div>
    </div>

            <?php else: ?>

                <h2 style="text-align:center; margin-bottom:10px;">Daftar Hadir</h2>
                <h3 style="text-align:center; color:var(--primary-color); margin-bottom:px;"><?php echo htmlspecialchars($event['title']); ?></h3>
                
                <?php if (isset($error)): ?>
                    <div style="background:#fee; color:red; padding:10px; margin-bottom:15px; border-radius:5px;"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST">
    <?php echo csrf_field(); ?>
                    <?php if (empty($form_fields)): ?>
                        <p style="text-align:center;">Tidak ada form tambahan.</p>
                    <?php endif; ?>

                    <?php foreach ($form_fields as $field): 
                        // Auto-fill logic
                        $auto_value = '';
                        $label = strtolower($field['field_label']);
                        
                        if (!empty($user_data)) {
                            if (strpos($label, 'nama') !== false && strpos($label, 'instansi') === false) {
                                $auto_value = $user_data['fullname'];
                            } elseif (strpos($label, 'instansi') !== false || strpos($label, 'institusi') !== false) {
                                $auto_value = $user_data['institution'];
                            } elseif (strpos($label, 'hp') !== false || strpos($label, 'wa') !== false || strpos($label, 'phone') !== false) {
                                $auto_value = $user_data['phone_number'];
                            } elseif (strpos($label, 'umur') !== false || strpos($label, 'usia') !== false) {
                                if (!empty($user_data['birth_date'])) {
                                    $birthDate = new DateTime($user_data['birth_date']);
                                    $today = new DateTime();
                                    $auto_value = $today->diff($birthDate)->y;
                                }
                            }
                        }
                    ?>
                    <div class="form-group">
                        <label><?php echo htmlspecialchars($field['field_label']); ?></label>
                        
                        <?php if ($field['field_type'] === 'textarea'): ?>
                            <textarea name="field_<?php echo $field['id']; ?>" rows="3" <?php echo $field['is_required'] ? 'required' : ''; ?>><?php echo htmlspecialchars($auto_value); ?></textarea>
                        
                        <?php elseif ($field['field_type'] === 'select'): ?>
                            <select name="field_<?php echo $field['id']; ?>" <?php echo $field['is_required'] ? 'required' : ''; ?>>
                                <option value="">-- Pilih --</option>
                                <?php 
                                    $opts = explode(',', $field['field_options']);
                                    foreach ($opts as $opt) {
                                        $opt_trimmed = trim($opt);
                                        $selected = ($opt_trimmed == $auto_value) ? 'selected' : '';
                                        echo "<option value='".$opt_trimmed."' $selected>".$opt_trimmed."</option>";
                                    }
                                ?>
                            </select>
                        
                        <?php elseif ($field['field_type'] === 'date'): ?>
                            <input type="date" name="field_<?php echo $field['id']; ?>" <?php echo $field['is_required'] ? 'required' : ''; ?>>
                        
                        <?php else: ?>
                            <input type="<?php echo $field['field_type']; ?>" name="field_<?php echo $field['id']; ?>" value="<?php echo htmlspecialchars($auto_value); ?>" <?php echo $field['is_required'] ? 'required' : ''; ?>>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    
                    <button type="submit" class="btn-primary" style="margin-top:20px;">Kirim Kehadiran</button>
                </form>

            <?php endif; ?>
        </div>
    </div>

    <script>
        function showThankYou() {
            alert("Terima kasih telah mengikuti event ini!");
            window.location.href = "../index.php";
        }
    </script>
</body>
</html>