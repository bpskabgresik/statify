<?php
require_once '../config/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_post();
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? ''); 
    $gender = trim($_POST['gender'] ?? '');
    $institution = trim($_POST['institution'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $birth_date = trim($_POST['birth_date'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($fullname) || empty($username) || empty($password) || empty($email) || empty($gender) || empty($institution)) {
        $error = "Semua field wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $error = "Format email tidak valid.";
    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
        $error = "Username 3-30 karakter: huruf, angka, titik, atau garis bawah.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } elseif ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak sesuai.";
    } else {
        // Check if username or email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email");
        $stmt->execute([':username' => $username, ':email' => $email]);
        if ($stmt->fetch()) {
            $error = "Username atau Email sudah digunakan.";
        } else {
            // Hash password
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            
            // Insert
            $sql = "INSERT INTO users (fullname, username, email, gender, institution, phone_number, birth_date, password, role) VALUES (:fullname, :username, :email, :gender, :institution, :phone_number, :birth_date, :password, 'user')";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([
                ':fullname' => $fullname, 
                ':username' => $username, 
                ':email' => $email,
                ':gender' => $gender,
                ':institution' => $institution,
                ':phone_number' => $phone_number,
                ':birth_date' => $birth_date,
                ':password' => $hashed
            ])) {
                $new_user_id = $pdo->lastInsertId();
                session_regenerate_id(true);
                
                // Set Session for Auto-Login
                $_SESSION['user_id'] = $new_user_id;
                $_SESSION['username'] = $username;
                $_SESSION['role'] = 'user';
                $_SESSION['fullname'] = $fullname;

                $redirect_url = "../user/profile.php"; // Default to profile

                // If event_id is present, auto-register as participant AND redirect to certificate
                $eid = filter_var($_GET['event_id'] ?? null, FILTER_VALIDATE_INT);
                if ($eid) {
                    $redirect_url = "generate_cert.php?id=$eid";

                    $cert_code = make_cert_code();
                    try {
                        $stmt_part = $pdo->prepare("INSERT INTO participants (user_id, event_id, certificate_code) VALUES (?, ?, ?)");
                        $stmt_part->execute([$new_user_id, $eid, $cert_code]);
                    } catch (Exception $e) {
                         // Ignore duplicate entry
                    }
                }
                
                echo "<script>
                        alert('Registrasi berhasil! Anda akan dialihkan.');
                        window.location.href = '$redirect_url';
                      </script>";
                exit;
            } else {
                $error = "Terjadi kesalahan sistem.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Statify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="../assets/img/logo1.png">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --primary-color: #2b95e3;
            --text-color: #333;
            --gray-color: #777;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: #f4f7f6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
            padding: 40px 0;
        }

        /* Decorative Corners */
        .decoration {
            position: absolute;
            width: 150px;
            height: 150px;
            border-radius: 20px;
            z-index: -1;
        }
        .dec-top-left { top: -40px; left: -40px; background: #2ecc71; transform: rotate(45deg); }
        .dec-top-right { top: -40px; right: -40px; background: #3498db; transform: rotate(45deg); }
        .dec-bottom-left { bottom: -40px; left: -40px; background: #e67e22; transform: rotate(45deg); }
        .dec-bottom-right { bottom: -40px; right: -40px; background: #27ae60; transform: rotate(45deg); }

        .auth-card {
            background: white;
            width: 100%;
            max-width: 31.25rem; /* 500px */
            padding: 2.5rem; /* 40px */
            border-radius: 1.25rem; /* 20px */
            box-shadow: rgba(0, 0, 0, 0.35) 0px 0.3125rem 0.9375rem;
            position: relative;
            z-index: 1;
            text-align: center;
        }


        .logo-container {
            margin-bottom: 20px;
        }

        .logo {
            width: 80px;
            height: auto;
            margin-bottom: 15px;
        }

        .brand-name {
            font-size: 24px;
            font-weight: 700;
            color: #0f2b46;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .brand-tagline {
            font-size: 14px;
            color: #555;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 15px;
            position: relative;
        }

        .input-icon {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            color: #aaa;
            font-size: 16px;
            pointer-events: none;
        }

        .form-control {
            width: 100%;
            padding: 12px 45px 12px 20px;
            border: 1px solid #a4a3a3ff;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            transition: all 0.3s ease;
            color: #333;
            background: white;
        }

        .form-control::placeholder { color: #aaa; }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(43, 149, 227, 0.1);
        }

        select.form-control {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
        }

        .btn-login {
            background: #2b95e3;
            background: linear-gradient(to right, #2b95e3, #2575bf);
            color: white;
            border: none;
            width: 50%;
            padding: 15px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(43, 149, 227, 0.3);
            transition: transform 0.2s;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 10px;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(43, 149, 227, 0.4);
        }

        .footer-text {
            margin-top: 25px;
            font-size: 14px;
            color: #666;
        }

        .signup-link {
            color: #e67e22;
            text-decoration: none;
            font-weight: 600;
            border-bottom: 1px solid transparent;
            transition: border-color 0.2s;
        }
        
        .signup-link:hover { border-bottom-color: #e67e22; }

        .error-msg { 
            background: #fee; 
            color: #e74c3c; 
            padding: 12px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            font-size: 14px;
            text-align: left;
            border-left: 4px solid #e74c3c;
        }
        
        .success-msg { 
            background: #d4edda; 
            color: #155724; 
            padding: 12px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            font-size: 14px;
            text-align: left;
            border-left: 4px solid #28a745;
        }

        @media (max-width: 480px) {
            body { background-color: white; padding: 0; align-items: flex-start; }
            .auth-card {
                width: 100%;
                min-height: 100vh;
                max-width: none;
                border-radius: 0;
                box-shadow: none;
                display: flex;
                flex-direction: column;
                justify-content: center;
                padding: 40px 30px;
                margin: 0;
            }
            .decoration { 
                display: block; 
                opacity: 0.5; 
                z-index: 10; 
                pointer-events: none;
            }
        }
    </style>
    <script>
        function toggleRegisterPasswords() {
            const p1 = document.getElementById('reg_password');
            const p2 = document.getElementById('reg_confirm');
            if (p1.type === "password") {
                p1.type = "text";
                p2.type = "text";
            } else {
                p1.type = "password";
                p2.type = "password";
            }
        }
    </script>
</head>
<body>

    <!-- Decorative Elements -->
    <div class="decoration dec-top-left"></div>
    <div class="decoration dec-top-right"></div>
    <div class="decoration dec-bottom-left"></div>
    <div class="decoration dec-bottom-right"></div>



    <div class="auth-card">
        <div class="logo-container">
            <img src="../assets/img/logoStatify.png" alt="Statify Logo" class="logo" style="width: 100px; height: auto;">
        </div>

        <h2 style="margin-bottom: 20px; color: var(--text-color); font-weight: 600;">Daftar Akun</h2>

        <?php if ($error): ?>
            <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success-msg"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
            <p style="text-align:center"><a href="../auth/login.php" class="signup-link">Login Sekarang</a></p>
        <?php else: ?>

        <?php
        // Pre-fill logic
        $pf_fullname = '';
        $pf_email = '';
        $pf_username = '';
        $pf_institution = '';
        $pf_phone = '';

        if (isset($_GET['from_attendance']) && isset($_SESSION['attendance_smart_claim'])) {
            $claim = $_SESSION['attendance_smart_claim'];
            $pf_fullname = $claim['fullname'] ?? '';
            $pf_email = $claim['email'] ?? '';
            $pf_phone = $claim['phone'] ?? ''; 
            // Default username to phone number if available, can be changed
            $pf_username = $claim['phone'] ?? '';
            $pf_institution = $claim['institution'] ?? '';
        }
        ?>

        <form method="POST">
    <?php echo csrf_field(); ?>
            <div class="form-group">
                <input type="text" name="fullname" class="form-control" placeholder="Nama Lengkap" value="<?php echo htmlspecialchars($pf_fullname); ?>" required>
                <i class="far fa-id-card input-icon"></i>
            </div>
            
            <div class="form-group">
                <input type="text" name="username" class="form-control" placeholder="Username" value="<?php echo htmlspecialchars($pf_username); ?>" required>
                <i class="far fa-user input-icon"></i>
                <?php if($pf_username): ?>
                    <small style="display:block; text-align:left; color:#777; font-size:11px; margin-top:3px; margin-left:5px;">*Diambil dari input kehadiran</small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <input type="email" name="email" class="form-control" placeholder="Email Address" value="<?php echo htmlspecialchars($pf_email); ?>" required>
                <i class="far fa-envelope input-icon"></i>
            </div>

            <div class="form-group">
                <select name="gender" class="form-control" required style="color: #333;">
                    <option value="" disabled selected>Pilih Jenis Kelamin</option>
                    <option value="Laki-laki">Laki-laki</option>
                    <option value="Perempuan">Perempuan</option>
                </select>
                <i class="fas fa-venus-mars input-icon"></i>
            </div>

            <div class="form-group">
                <input type="text" name="institution" class="form-control" placeholder="Asal Instansi" value="<?php echo htmlspecialchars($pf_institution); ?>" required>
                <i class="far fa-building input-icon"></i>
            </div>

            <div class="form-group">
                <input type="text" name="phone_number" class="form-control" placeholder="No HP / WhatsApp" value="<?php echo htmlspecialchars($pf_phone); ?>" required>
                <i class="fas fa-phone input-icon"></i>
            </div>

             <div class="form-group">
                <input type="text" onfocus="(this.type='date')" name="birth_date" class="form-control" placeholder="Tanggal Lahir" required>
                <i class="fas fa-birthday-cake input-icon"></i>
            </div>

            <div class="form-group">
                <input type="password" name="password" id="reg_password" class="form-control" placeholder="Password" required>
                <i class="fas fa-lock input-icon"></i>
            </div>

            <div class="form-group">
                <input type="password" name="confirm_password" id="reg_confirm" class="form-control" placeholder="Konfirmasi Password" required>
                <i class="fas fa-lock input-icon"></i>
            </div>

            <div style="margin-bottom: 20px; text-align: left;">
                <label style="font-size: 13px; color: #555; cursor: pointer; display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" onclick="toggleRegisterPasswords()" style="width: 16px; height: 16px; accent-color: #2b95e3;"> Tampilkan Password
                </label>
            </div>

            <button type="submit" class="btn-login">DAFTAR</button>
        </form>
        <?php endif; ?>
