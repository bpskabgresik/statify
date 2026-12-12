<?php
require_once '../config/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require_post();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Mohon isi semua field.";
    } elseif (login_is_locked($pdo, $username)) {
        // Terlalu banyak percobaan gagal: tolak sementara (anti brute-force)
        $error = "Terlalu banyak percobaan login. Coba lagi dalam 15 menit.";
    } else {
        // Login by Username only
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :u");
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch();

        // Hash tiruan agar waktu respon sama walau username tidak ada
        $hash = $user['password'] ?? '$2y$10$usesomesillystringforsaltuQ7pQe3w5XZ1b9o9s7k2m4u6w8y0aC';
        if (password_verify($password, $hash) && $user) {
            login_clear_failures($pdo, $username);
            session_regenerate_id(true);   // cegah session fixation
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: ../admin/dashboard.php");
            } else {
                // Check if there is a claim action
                $eid = filter_var($_GET['event_id'] ?? null, FILTER_VALIDATE_INT);
                if (($_GET['action'] ?? '') === 'claim_cert' && $eid) {
                    header("Location: ../user/generate_cert.php?id=" . $eid . "&auto_register=1");
                } else {
                    header("Location: ../index.php");
                }
            }
            exit;
        } else {
            login_record_failure($pdo, $username);
            $error = "Username atau password salah.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Statify</title>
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
            overflow: hidden;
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
            max-width: 30rem; /* 480px */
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
            margin-bottom: 20px;
            position: relative;
        }

        .input-icon {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            color: #aaa;
            font-size: 16px;
        }

        .form-control {
            width: 100%;
            padding: 15px 45px 15px 20px;
            border: 1px solid #a4a3a3ff;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            transition: all 0.3s ease;
            color: #333;
        }

        .form-control::placeholder { color: #aaa; }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(43, 149, 227, 0.1);
        }

        .auth-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            font-size: 13px;
        }

        .check-group {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #555;
            cursor: pointer;
        }
        
        .check-group input[type="checkbox"] {
            accent-color: #27ae60;
            width: 16px; 
            height: 16px;
        }

        .forgot-link {
            color: #e67e22;
            text-decoration: none;
            font-weight: 500;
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

        <?php if ($error): ?>
            <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?php echo e($error); ?></div>
        <?php endif; ?>

        <?php
        // Pre-fill Logic
        $pf_login_id = '';
        if (isset($_SESSION['attendance_smart_claim'])) {
            $claim = $_SESSION['attendance_smart_claim'];
            if (!empty($claim['found_username'])) {
                $pf_login_id = $claim['found_username'];
            } elseif (!empty($claim['phone'])) {
                $pf_login_id = $claim['phone'];
            }
        }
        ?>

        <form method="POST">
    <?php echo csrf_field(); ?>
            <div class="form-group">
                <input type="text" name="username" class="form-control" placeholder="Username" value="<?php echo htmlspecialchars($pf_login_id); ?>" required>
                <i class="far fa-user input-icon"></i>
            </div>
            
            <div class="form-group">
                <input type="password" name="password" id="password" class="form-control" placeholder="Password" required>
                <i class="fas fa-lock input-icon"></i>
            </div>
            
            <div style="margin-bottom: 20px; text-align: left;">
                <label style="font-size: 13px; color: #555; cursor: pointer; display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" onclick="togglePassword('password', null)" style="width: 16px; height: 16px; accent-color: #2b95e3;"> Tampilkan Password
                </label>
            </div>

            <!-- <div class="auth-options">
                <label class="check-group">
                    <input type="checkbox" name="remember">
                    Remember me
                </label>
                <a href="#" class="forgot-link">Forgot Password?</a>
            </div> -->

            <button type="submit" class="btn-login">LOG IN</button>
        </form>

        <p class="footer-text">
            Don't have an account? <a href="../user/register.php" class="signup-link">Sign up now</a>
        </p>
        <p style="margin-top: 10px; font-size: 12px; opacity: 0.7;">
            <a href="../index.php" style="font-weight: bold; color: #333; text-decoration: none;">&larr; Back to Home</a>
        </p>
    </div>

    <script>
        function togglePassword(inputId, icon) {
            const input = document.getElementById(inputId);
            // If icon is null, it means called from checkbox (generic toggle logic)
            // But checkbox state is separate. 
            // Better logic: specific function for checkbox or generic.
            // Since I'm using checkbox onclick, I can just check the input type.
            if (input.type === "password") {
                input.type = "text";
            } else {
                input.type = "password";
            }
        }
    </script>
</body>
</html>
