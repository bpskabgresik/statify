<?php
require_once '../config/config.php';

// Auth Check
require_admin();

// Fetch Admin Data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();

// Fetch Real Stats
$count_events = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$count_certificates = $pdo->query("SELECT COUNT(*) FROM participants WHERE certificate_code IS NOT NULL")->fetchColumn();
?>
<?php
// Handle Profile Update
$update_success = false;
$update_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    csrf_require_post();
    $fullname = trim($_POST['fullname']);
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($fullname)) {
        $update_error = "Fullname cannot be empty.";
    } else {
        // Prepare update query
        $sql = "UPDATE users SET fullname = :fullname";
        $params = [':fullname' => $fullname];

        // Check password update
        if (!empty($new_password)) {
            if (strlen($new_password) < 8) {
                $update_error = "Password minimal 8 karakter.";
            } elseif ($new_password !== $confirm_password) {
                $update_error = "Passwords do not match.";
            } else {
                $sql .= ", password = :password";
                $params[':password'] = password_hash($new_password, PASSWORD_DEFAULT);
                session_regenerate_id(true);
            }
        }

        if (empty($update_error)) {
            $sql .= " WHERE id = :id";
            $params[':id'] = $_SESSION['user_id'];
            
            try {
                $stmt_update = $pdo->prepare($sql);
                $stmt_update->execute($params);
                $update_success = true;
                
                // Refresh admin data
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $admin = $stmt->fetch();
            } catch (PDOException $e) {
                error_log('[Statify] admin_profile: ' . $e->getMessage());
                $update_error = "Gagal memperbarui profil. Silakan coba lagi.";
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
    <title>Admin Profile - Statify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/img/logo1.png">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f2f5;
            margin: 0;
            overflow-x: hidden;
        }

        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Override main content to support the specific background without affecting other pages */
        .profile-main-content {
            flex-grow: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            background: linear-gradient(135deg, #e0eafc 0%, #cfdef3 100%);
            overflow: hidden;
            padding: 20px;
        }

        /* Decorative Corners (From Login/Register) */
        .decoration {
            position: absolute;
            width: 150px;
            height: 150px;
            border-radius: 20px;
            z-index: 1; /* Below card (z-index 10) but above background */
        }
        .dec-top-left { top: -40px; left: -40px; background: #2ecc71; transform: rotate(45deg); }
        .dec-top-right { top: -40px; right: -40px; background: #3498db; transform: rotate(45deg); }
        .dec-bottom-left { bottom: -40px; left: -40px; background: #e67e22; transform: rotate(45deg); }
        .dec-bottom-right { bottom: -40px; right: -40px; background: #27ae60; transform: rotate(45deg); }

        /* Glass Card */
        .glass-profile-card {
            width: 100%;
            max-width: 400px;
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 30px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.1);
            padding: 20px 30px;
            text-align: center;
            position: relative;
            z-index: 10;
        }

        /* Logo Section */
        .card-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            color: #1a2b3c;
        }

        .card-header img {
            height: 30px;
            width: auto;
        }

        .card-header span {
            font-weight: 600;
            font-size: 1.1rem;
            letter-spacing: 0.5px;
        }

        /* Avatar */
        .avatar-section {
            display: inline-block;
            position: relative;
            margin-bottom: 20px;
        }

        .avatar-ring {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            padding: 5px;
            /* Conic gradient for the colorful ring */
            background: conic-gradient(from 180deg, 
                #0056B3 0%, 
                #00CFFF 25%, 
                #28A745 50%, 
                #FFD700 75%, 
                #ff4757 90%, 
                #0056B3 100%
            );
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            border: 5px solid rgba(255, 255, 255, 0.9);
            background-color: white;
        }

        /* Text Info */
        .admin-name {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1a2b3c;
            margin-bottom: 5px;
        }

        .admin-role {
            font-size: 1rem;
            color: #3498db; /* Specific Blue */
            margin-bottom: 10px;
            font-weight: 500;
        }

        /* Buttons Grid */
        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 40px;
        }

        .btn-glass-outline {
            padding: 12px;
            border: 1px solid #1a2b3c;
            border-radius: 12px;
            background: transparent;
            color: #1a2b3c;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 0.9rem;
            cursor: pointer;
        }

        .btn-glass-outline:hover {
            background: rgba(26, 43, 60, 0.05);
            transform: translateY(-2px);
        }

        .btn-glass-primary {
            padding: 12px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #FF8C00 0%, #FFD700 100%);
            color: white;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 0.9rem;
            box-shadow: 0 4px 15px rgba(255, 140, 0, 0.3);
            display: inline-block;
        }

        .btn-glass-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 140, 0, 0.4);
        }

        /* Contact Info */
        .contact-info-section {
            text-align: left;
        }

        .contact-label {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #666;
            margin-bottom: 15px;
            display: block;
            font-weight: 600;
            text-align: center;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 12px;
            color: #333;
            font-size: 0.95rem;
            background: rgba(255,255,255,0.4);
            padding: 10px 15px;
            border-radius: 10px;
        }
        
        .contact-item i {
            color: #3498db;
            width: 20px;
            text-align: center;
        }

        /* Modal Styles */
        .modal {
            display: none; 
            position: fixed; 
            z-index: 1000; 
            left: 0;
            top: 0;
            width: 100%; 
            height: 100%; 
            overflow: auto; 
            background-color: rgba(0,0,0,0.5); 
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background-color: #fff;
            margin: 10% auto; 
            padding: 0;
            border-radius: 20px;
            width: 90%;
            max-width: 450px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            animation: modalFadeIn 0.3s;
        }

        @keyframes modalFadeIn {
            from {opacity: 0; transform: translateY(-50px);}
            to {opacity: 1; transform: translateY(0);}
        }

        .modal-header {
            padding: 20px 25px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
            color: #1a2b3c;
        }

        .close-modal {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close-modal:hover {
            color: #333;
        }

        .modal-body {
            padding: 25px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
            font-size: 0.9rem;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 1rem;
            background: #fafafa;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3498db;
            background: #fff;
        }

        .btn-save {
            width: 100%;
            background: linear-gradient(135deg, #FF8C00 0%, #FFD700 100%);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            font-size: 1rem;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 140, 0, 0.3);
        }

        /* Alert */
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
            text-align: left;
        }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-wrapper {
                flex-direction: column;
            }
            .glass-profile-card {
                margin: 20px;
            }
        }
    </style>
</head>
<body>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content with custom class for this page -->
    <main class="profile-main-content">
        <!-- Decorative Elements -->
        <div class="decoration dec-top-left"></div>
        <div class="decoration dec-top-right"></div>
        <div class="decoration dec-bottom-left"></div>
        <div class="decoration dec-bottom-right"></div>

        <div class="glass-profile-card">
            <?php if ($update_success): ?>
                <div class="alert alert-success">Profile updated successfully!</div>
            <?php endif; ?>
            <?php if ($update_error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($update_error); ?></div>
            <?php endif; ?>

            <!-- Header -->
            <div class="card-header">
                <img src="../assets/img/logoStatifyMini.png" alt="Logo">
                <span>STATIFY Admin</span>
            </div>

            <!-- Avatar -->
            <div class="avatar-section">
                <div class="avatar-ring">
                    <!-- Placeholder Avatar -->
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($admin['fullname']); ?>&background=0D8ABC&color=fff&size=256" alt="Profile" class="avatar-img">
                </div>
            </div>

            <!-- Name Info -->
            <h2 class="admin-name"><?php echo htmlspecialchars($admin['fullname']); ?></h2>
            <div class="admin-role">Super Admin</div>

            <!-- Buttons -->
            <div class="action-buttons">
                <button type="button" class="btn-glass-outline" onclick="openEditModal()">Edit Profile</button>
                <a href="../auth/logout.php" class="btn-glass-primary">Log Out</a>
            </div>

            <!-- Contact Info -->
            <div class="contact-info-section">
                <span class="contact-label">CONTACT INFORMATION</span>
                
                <div class="contact-item">
                    <i class="fas fa-phone-alt"></i>
                    <span>(031) 3954787</span>
                </div>
                
                <div class="contact-item">
                    <i class="far fa-envelope"></i>
                    <span>bps3525@bps.go.id</span>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Edit Profile Modal -->
<div id="editProfileModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Profile</h2>
            <span class="close-modal" onclick="closeEditModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" action="">
    <?php echo csrf_field(); ?>
                <input type="hidden" name="update_profile" value="1">
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" value="<?php echo htmlspecialchars($admin['fullname']); ?>" required>
                </div>

                <div class="form-group">
                    <label>New Password (Optional)</label>
                    <input type="password" name="password" placeholder="Leave blank to keep current">
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" placeholder="Confirm new password">
                </div>

                <button type="submit" class="btn-save">Save Changes</button>
            </form>
        </div>
    </div>
</div>

<script>
    // Get the modal
    var modal = document.getElementById("editProfileModal");

    // Open Modal
    function openEditModal() {
        modal.style.display = "block";
    }

    // Close Modal
    function closeEditModal() {
        modal.style.display = "none";
    }

    // Close when clicking outside
    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>

<?php include 'includes/scripts.php'; ?>
</body>
</html>
