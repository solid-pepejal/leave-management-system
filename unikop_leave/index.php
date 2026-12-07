<?php
/**
 * KOLEJ UNIKOP - Staff Leave Management System
 * Enhanced User-Friendly Interface with Full Admin Staff Directory View
 */

session_start();

// ----------------------------------------------------
// 1. DATABASE CONNECTION
// ----------------------------------------------------
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "unikop_leave_db";

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("<div style='text-align:center; margin-top:50px; font-family:sans-serif;'>
            <h3 style='color:#dc2626;'>Unable to Connect to Database!</h3>
            <p>Please make sure Apache & MySQL in your XAMPP Control Panel are <strong>STARTED</strong>.</p>
         </div>");
}

$swal_icon = "";
$swal_title = "";
$swal_text = "";
$active_tab = "login";
$view_page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Official UNIKOP Logo Container
$unikop_logo_html = '
<div style="background: #ffffff; padding: 6px 16px; border-radius: 12px; display: inline-block; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
    <img src="logo unikop.png" alt="Kolej UNIKOP Logo" style="height: 50px; width: auto;">
</div>';
// Leave Entitlement Limits
$leave_type_limits = [
    'Annual Leave'                 => 14,
    'Medical Leave'                => 14,
    'Hospitalization Leave'        => 60,
    'Replacement Leave'            => 5,
    'Compassionate Leave'          => 3,
    'Maternity/Paternity Leave'    => 90,
    'Unrecorded Leave'             => 7,
    'Unpaid Leave'                 => 30
];

// Helper Function: Dynamic Friendly Greeting
function getFriendlyGreeting() {
    $hour = date('H');
    if ($hour < 12) {
        return "Good Morning ☀️";
    } elseif ($hour < 18) {
        return "Good Afternoon 🌤️";
    } else {
        return "Good Evening 🌙";
    }
}

// ----------------------------------------------------
// 2. LOGOUT PROCESS
// ----------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

// ----------------------------------------------------
// 3. NEW USER REGISTRATION
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_register'])) {
    $active_tab = "register";
    $staff_id   = trim($_POST['staff_id']);
    $name       = trim($_POST['name']);
    $email      = trim($_POST['email']);
    $password   = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $position   = trim($_POST['position']);
    $department = trim($_POST['department']);
    $school     = ($department === 'academic') ? trim($_POST['school']) : NULL;
    $role       = $_POST['role'];

    $stmt_check = $conn->prepare("SELECT id FROM users WHERE staff_id = ? OR email = ?");
    if ($stmt_check) {
        $stmt_check->bind_param("ss", $staff_id, $email);
        $stmt_check->execute();
        $res_check = $stmt_check->get_result();

        if ($res_check->num_rows > 0) {
            $swal_icon = "error";
            $swal_title = "Registration Failed";
            $swal_text = "The Staff ID or Email is already registered in our system.";
        } else {
            $stmt_ins = $conn->prepare("INSERT INTO users (staff_id, name, email, password, position, department, school, role, leave_balance) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 14)");
            if ($stmt_ins) {
                $stmt_ins->bind_param("ssssssss", $staff_id, $name, $email, $password, $position, $department, $school, $role);
                if ($stmt_ins->execute()) {
                    $swal_icon = "success";
                    $swal_title = "Welcome Aboard!";
                    $swal_text = "Your account has been created successfully. You can now log in.";
                    $active_tab = "login";
                } else {
                    $swal_icon = "error";
                    $swal_title = "Database Error";
                    $swal_text = $stmt_ins->error;
                }
            }
        }
    }
}

// ----------------------------------------------------
// 4. USER LOGIN
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_login'])) {
    $active_tab = "login";
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt_login = $conn->prepare("SELECT * FROM users WHERE email = ?");
    if ($stmt_login) {
        $stmt_login->bind_param("s", $email);
        $stmt_login->execute();
        $result = $stmt_login->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['staff_id']  = $user['staff_id'];
                $_SESSION['name']      = $user['name'];
                $_SESSION['role']      = $user['role'];
                $_SESSION['department']= $user['department'];
                $_SESSION['school']    = $user['school'];
                header("Location: index.php");
                exit();
            } else {
                $swal_icon = "error";
                $swal_title = "Incorrect Password";
                $swal_text = "Please check your password and try again.";
            }
        } else {
            $swal_icon = "error";
            $swal_title = "Account Not Found";
            $swal_text = "We couldn't find an account matching that email address.";
        }
    }
}

// ----------------------------------------------------
// 5. UPDATE PROFILE DETAILS
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_update_profile']) && isset($_SESSION['user_id'])) {
    $user_id    = $_SESSION['user_id'];
    $name       = trim($_POST['name']);
    $email      = trim($_POST['email']);
    $position   = trim($_POST['position']);
    $department = trim($_POST['department']);
    $school     = ($department === 'academic') ? trim($_POST['school']) : NULL;

    $stmt_upd = $conn->prepare("UPDATE users SET name = ?, email = ?, position = ?, department = ?, school = ? WHERE id = ?");
    if ($stmt_upd) {
        $stmt_upd->bind_param("sssssi", $name, $email, $position, $department, $school, $user_id);
        if ($stmt_upd->execute()) {
            $_SESSION['name']       = $name;
            $_SESSION['department'] = $department;
            $_SESSION['school']     = $school;
            $swal_icon  = "success";
            $swal_title = "Profile Updated";
            $swal_text  = "Your details have been updated successfully!";
        } else {
            $swal_icon  = "error";
            $swal_title = "Update Failed";
            $swal_text  = $stmt_upd->error;
        }
    }
}

// ----------------------------------------------------
// 6. CHANGE PASSWORD
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_change_password']) && isset($_SESSION['user_id'])) {
    $user_id      = $_SESSION['user_id'];
    $current_pass = $_POST['current_password'];
    $new_pass     = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    $stmt_pwd = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt_pwd->bind_param("i", $user_id);
    $stmt_pwd->execute();
    $pwd_res = $stmt_pwd->get_result()->fetch_assoc();

    if (!password_verify($current_pass, $pwd_res['password'])) {
        $swal_icon  = "error";
        $swal_title = "Verification Failed";
        $swal_text  = "Your current password is incorrect.";
    } elseif ($new_pass !== $confirm_pass) {
        $swal_icon  = "warning";
        $swal_title = "Passwords Do Not Match";
        $swal_text  = "New password and confirmation password must match.";
    } else {
        $hashed_new = password_hash($new_pass, PASSWORD_DEFAULT);
        $stmt_upd_pwd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt_upd_pwd->bind_param("si", $hashed_new, $user_id);
        if ($stmt_upd_pwd->execute()) {
            $swal_icon  = "success";
            $swal_title = "Password Updated";
            $swal_text  = "Your password has been changed successfully.";
        }
    }
}

// ----------------------------------------------------
// 7. APPLY LEAVE (STAFF)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_apply_leave']) && isset($_SESSION['user_id'])) {
    $staff_id        = $_SESSION['staff_id'];
    $leave_type      = $_POST['leave_type'];
    $start_date      = $_POST['start_date'];
    $end_date        = $_POST['end_date'];
    $remarks         = trim($_POST['remarks']);
    $emergency_name  = trim($_POST['emergency_name']);
    $emergency_phone = trim($_POST['emergency_phone']);
    $mc_filename     = NULL;

    $d1 = new DateTime($start_date);
    $d2 = new DateTime($end_date);
    $total_days = $d2->diff($d1)->days + 1;

    if ($d2 < $d1) {
        $swal_icon  = "warning";
        $swal_title = "Invalid Date Selection";
        $swal_text  = "End date cannot be earlier than start date.";
    } else {
        $stmt_type_used = $conn->prepare("SELECT SUM(total_days) AS used_days FROM leave_applications WHERE staff_id = ? AND leave_type = ? AND status = 'Approved'");
        $stmt_type_used->bind_param("ss", $staff_id, $leave_type);
        $stmt_type_used->execute();
        $used_for_type = $stmt_type_used->get_result()->fetch_assoc()['used_days'] ?? 0;

        $max_allowed_days = $leave_type_limits[$leave_type] ?? 30;
        $remaining_for_type = $max_allowed_days - $used_for_type;

        if ($total_days > $remaining_for_type) {
            $swal_icon  = "error";
            $swal_title = "Leave Limit Exceeded";
            $swal_text  = "You requested $total_days day(s), but you only have $remaining_for_type day(s) left for $leave_type.";
        } else {
            if (isset($_FILES['mc_file']) && $_FILES['mc_file']['error'] === UPLOAD_ERR_OK) {
                $file_tmp   = $_FILES['mc_file']['tmp_name'];
                $file_name  = $_FILES['mc_file']['name'];
                $file_ext   = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed    = array('pdf', 'jpg', 'jpeg', 'png');

                if (in_array($file_ext, $allowed)) {
                    $mc_filename = "DOC_" . $staff_id . "_" . time() . "." . $file_ext;
                    $upload_dir = "uploads/";

                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    move_uploaded_file($file_tmp, $upload_dir . $mc_filename);
                } else {
                    $swal_icon  = "error";
                    $swal_title = "Unsupported File";
                    $swal_text  = "Only PDF, JPG, JPEG & PNG files are accepted.";
                }
            }

            if (empty($swal_icon)) {
                $stmt_leave = $conn->prepare("INSERT INTO leave_applications (staff_id, leave_type, start_date, end_date, total_days, remarks, emergency_name, emergency_phone, mc_file) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                if ($stmt_leave) {
                    $stmt_leave->bind_param("ssssissss", $staff_id, $leave_type, $start_date, $end_date, $total_days, $remarks, $emergency_name, $emergency_phone, $mc_filename);
                    if ($stmt_leave->execute()) {
                        $swal_icon  = "success";
                        $swal_title = "Application Submitted!";
                        $swal_text  = "Your leave request has been sent for approval.";
                    }
                }
            }
        }
    }
}

// ----------------------------------------------------
// 8. LEAVE APPROVAL (ADMIN)
// ----------------------------------------------------
if (isset($_GET['action']) && isset($_GET['id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    $app_id = intval($_GET['id']);
    $status = ($_GET['action'] === 'approve') ? 'Approved' : (($_GET['action'] === 'reject') ? 'Rejected' : '');

    if (!empty($status)) {
        $stmt_upd = $conn->prepare("UPDATE leave_applications SET status = ? WHERE id = ?");
        if ($stmt_upd) {
            $stmt_upd->bind_param("si", $status, $app_id);
            $stmt_upd->execute();
            header("Location: index.php");
            exit();
        }
    }
}

// Fetch Current User Details
$user_data = null;
if (isset($_SESSION['user_id'])) {
    $stmt_me = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt_me->bind_param("i", $_SESSION['user_id']);
    $stmt_me->execute();
    $user_data = $stmt_me->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Leave System - Kolej UNIKOP</title>
    
    <!-- CSS Libraries -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        :root {
            --unikop-navy: #132143;
            --unikop-blue: #1d3557;
            --unikop-orange: #f26522;
            --unikop-gold: #ffb703;
            --bg-body: #f8fafc;
        }
        
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-body);
            min-height: 100vh;
            color: #0f172a;
        }

        .login-page-bg {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: 
                radial-gradient(circle at 10% 20%, rgba(242, 101, 34, 0.15) 0%, transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(29, 53, 87, 0.25) 0%, transparent 50%),
                linear-gradient(135deg, #0b132b 0%, #1c2541 50%, #132143 100%);
            position: relative;
            overflow: hidden;
            padding: 30px 15px;
        }

        .navbar-custom {
            background: linear-gradient(90deg, var(--unikop-navy) 0%, #1e293b 100%);
            border-bottom: 3.5px solid var(--unikop-orange);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }

        .auth-card-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 520px;
        }
        .auth-card {
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 28px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            overflow: hidden;
        }
        .auth-nav .nav-link {
            border: none;
            color: #64748b;
            font-weight: 700;
            padding: 16px;
            font-size: 0.95rem;
            background-color: #f1f5f9;
            transition: all 0.25s ease;
        }
        .auth-nav .nav-link.active {
            color: var(--unikop-navy);
            background-color: #ffffff;
            border-bottom: 3px solid var(--unikop-orange);
        }

        .form-control, .form-select {
            border-radius: 12px;
            padding: 12px 16px;
            border: 1.5px solid #cbd5e1;
            font-size: 0.95rem;
            background-color: #f8fafc;
        }
        .form-control:focus, .form-select:focus {
            background-color: #ffffff;
            border-color: var(--unikop-navy);
            box-shadow: 0 0 0 4px rgba(19, 33, 67, 0.12);
        }

        .btn-unikop {
            background: linear-gradient(135deg, var(--unikop-navy) 0%, #1e293b 100%);
            color: #ffffff;
            font-weight: 700;
            padding: 11px 20px;
            border-radius: 12px;
            border: none;
            box-shadow: 0 4px 14px rgba(19, 33, 67, 0.25);
            transition: all 0.2s ease;
        }
        .btn-unikop:hover {
            background: linear-gradient(135deg, #233763 0%, #0f172a 100%);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(19, 33, 67, 0.35);
        }

        .welcome-banner {
            background: linear-gradient(135deg, var(--unikop-navy) 0%, #1e293b 100%);
            color: #ffffff;
            border-radius: 20px;
            padding: 24px 30px;
            margin-bottom: 25px;
            box-shadow: 0 10px 25px rgba(19, 33, 67, 0.15);
            border-left: 6px solid var(--unikop-orange);
        }

        .card-dashboard {
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
            background: #ffffff;
        }
        .stat-card {
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.02);
            display: flex;
            align-items: center;
            gap: 14px;
            transition: all 0.25s ease;
            height: 100%;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.06);
            border-color: #cbd5e1;
        }
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }
        .profile-avatar {
            width: 96px;
            height: 96px;
            background: linear-gradient(135deg, var(--unikop-navy) 0%, #0f172a 100%);
            color: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.8rem;
            font-weight: 800;
            margin: 0 auto 15px;
            box-shadow: 0 8px 20px rgba(19, 33, 67, 0.25);
        }

        .staff-avatar-sm {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: var(--unikop-navy);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
        }

        @media print {
            .navbar-custom, .no-print, .btn, .stat-card, .profile-avatar, .welcome-banner {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                color: #000000 !important;
            }
            .card-dashboard {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
            }
            .print-header {
                display: block !important;
                text-align: center;
                margin-bottom: 25px;
                border-bottom: 2px solid #000;
                padding-bottom: 15px;
            }
            table {
                width: 100% !important;
                border-collapse: collapse !important;
            }
            table th, table td {
                border: 1px solid #666 !important;
                padding: 8px !important;
                font-size: 11px !important;
            }
        }
        .print-header {
            display: none;
        }
    </style>
</head>
<body>

<?php if (isset($_SESSION['user_id'])): ?>
    <!-- Top Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <?= $unikop_logo_html ?>
            </a>
            
            <div class="d-flex align-items-center gap-2 ms-auto">
                <a href="index.php?page=dashboard" class="btn btn-outline-light btn-sm rounded-pill px-3 <?= ($view_page === 'dashboard') ? 'active' : '' ?>">
                    <i class="fa-solid fa-house me-1"></i> Dashboard
                </a>

                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <!-- ADMIN ONLY MENU: STAFF DIRECTORY -->
                    <a href="index.php?page=staff_directory" class="btn btn-outline-warning btn-sm rounded-pill px-3 <?= ($view_page === 'staff_directory') ? 'active' : '' ?>">
                        <i class="fa-solid fa-users-gear me-1"></i> Staff Directory
                    </a>
                <?php endif; ?>

                <div class="dropdown ms-1">
                    <button class="btn btn-unikop text-white dropdown-toggle rounded-pill px-3 border border-secondary" type="button" data-bs-toggle="dropdown">
                        <i class="fa-regular fa-user-circle me-1"></i> <?= htmlspecialchars($_SESSION['name']) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2">
                        <li>
                            <div class="px-3 py-2 text-muted small border-bottom">
                                <strong><?= htmlspecialchars($_SESSION['staff_id']) ?></strong><br>
                                Role: <span class="badge bg-warning text-dark"><?= strtoupper($_SESSION['role']) ?></span>
                            </div>
                        </li>
                        <li>
                            <a class="dropdown-item py-2" href="index.php?page=profile">
                                <i class="fa-solid fa-user-gear me-2 text-primary"></i> Profile & Settings
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item py-2 text-danger" href="index.php?action=logout">
                                <i class="fa-solid fa-right-from-bracket me-2"></i> Log Out
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
<?php endif; ?>

<?php if (!isset($_SESSION['user_id'])): ?>
    <!-- ================= SIGN IN & REGISTER GUI ================= -->
    <div class="login-page-bg">
        <div class="auth-card-wrapper">
            <div class="text-center mb-4">
                <div class="d-inline-block">
                    <?= $unikop_logo_html ?>
                </div>
                <h5 class="text-white fw-bold mt-3 mb-0" style="letter-spacing: 1px;">STAFF LEAVE SYSTEM</h5>
                <small class="text-white-50">Kolej UNIKOP (Milik Koperasi Polis)</small>
            </div>

            <div class="card auth-card">
                <ul class="nav nav-pills nav-justified auth-nav" id="authTab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link <?= ($active_tab === 'login') ? 'active' : '' ?>" id="login-tab" data-bs-toggle="tab" data-bs-target="#login-panel" type="button">
                            <i class="fa-solid fa-right-to-bracket me-2"></i>Sign In
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?= ($active_tab === 'register') ? 'active' : '' ?>" id="register-tab" data-bs-toggle="tab" data-bs-target="#register-panel" type="button">
                            <i class="fa-solid fa-user-plus me-2"></i>Register
                        </button>
                    </li>
                </ul>

                <div class="card-body p-4 p-md-4">
                    <div class="tab-content" id="authTabContent">
                        
                        <!-- SIGN IN PANEL -->
                        <div class="tab-pane fade <?= ($active_tab === 'login') ? 'show active' : '' ?>" id="login-panel">
                            <div class="text-center mb-3">
                                <h5 class="fw-bold text-dark">Welcome Back! 👋</h5>
                                <p class="text-muted small">Please enter your official email and password to access the portal.</p>
                            </div>
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Official Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted"><i class="fa-regular fa-envelope"></i></span>
                                        <input type="email" name="email" class="form-control" placeholder="name@unikop.edu.my" required>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-lock"></i></span>
                                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                                    </div>
                                </div>
                                <button type="submit" name="btn_login" class="btn btn-unikop w-100 py-3 fs-6">
                                    Sign In To System <i class="fa-solid fa-arrow-right ms-2"></i>
                                </button>
                            </form>
                        </div>

                        <!-- REGISTER PANEL -->
                        <div class="tab-pane fade <?= ($active_tab === 'register') ? 'show active' : '' ?>" id="register-panel">
                            <div class="text-center mb-3">
                                <h5 class="fw-bold text-dark">Create Account 📝</h5>
                                <p class="text-muted small">Fill in the form below to register as a staff member.</p>
                            </div>
                            <form method="POST" action="">
                                <div class="row g-2">
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label fw-semibold small">Staff ID</label>
                                        <input type="text" name="staff_id" class="form-control" placeholder="e.g. STF2026" required>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label fw-semibold small">Full Name</label>
                                        <input type="text" name="name" class="form-control" placeholder="FULL NAME" required>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label fw-semibold small">Official Email</label>
                                        <input type="email" name="email" class="form-control" placeholder="name@unikop.edu.my" required>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label fw-semibold small">Password</label>
                                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label class="form-label fw-semibold small">Position / Title</label>
                                        <input type="text" name="position" class="form-control" placeholder="Lecturer / Executive" required>
                                    </div>

                                    <div class="col-md-6 mb-2">
                                        <label class="form-label fw-semibold small">Department</label>
                                        <select name="department" id="reg_department" class="form-select" onchange="toggleSchoolField('reg')" required>
                                            <option value="" selected disabled>-- Select Department --</option>
                                            <option value="academic">Academic</option>
                                            <option value="corporate office">Corporate Office</option>
                                            <option value="finance">Finance</option>
                                            <option value="hostel">Hostel</option>
                                            <option value="human resource">Human Resource</option>
                                            <option value="logistic">Logistic</option>
                                            <option value="quality assurance">Quality Assurance</option>
                                            <option value="registry">Registry</option>
                                            <option value="student affairs">Student Affairs</option>
                                            <option value="library">Library</option>
                                        </select>
                                    </div>

                                    <div class="col-md-12 mb-2" id="reg_school_box" style="display: none;">
                                        <label class="form-label fw-semibold small text-primary"><i class="fa-solid fa-graduation-cap me-1"></i> School / Faculty</label>
                                        <select name="school" id="reg_school" class="form-select border-primary">
                                            <option value="" selected disabled>-- Select School --</option>
                                            <option value="School of Science and Technology">School of Science and Technology</option>
                                            <option value="School of Management and Accounting">School of Management and Accounting</option>
                                            <option value="School of Investigation and Enforcement">School of Investigation and Enforcement</option>
                                        </select>
                                    </div>

                                    <div class="col-md-12 mb-2">
                                        <label class="form-label fw-semibold small">System Role</label>
                                        <select name="role" class="form-select">
                                            <option value="staff">Staff (Employee)</option>
                                            <option value="admin">Administrator (HR / Admin)</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" name="btn_register" class="btn btn-success w-100 mt-3 py-2 fw-semibold rounded-3">
                                    <i class="fa-solid fa-check-circle me-1"></i> Register Account
                                </button>
                            </form>
                        </div>

                    </div>
                </div>
            </div>

            <div class="text-center mt-4 text-white-50 small">
                &copy; <?= date('Y') ?> Kolej UNIKOP Leave System. All Rights Reserved.
            </div>
        </div>
    </div>

<?php else: ?>

    <!-- ================= MAIN INTERNAL DASHBOARD ================= -->
    <div class="container my-4">

        <div class="print-header">
            <?= $unikop_logo_html ?>
            <h3 style="margin: 10px 0 0 0; font-weight: bold;">KOLEJ UNIKOP</h3>
            <p style="margin: 2px 0; font-size: 13px; font-weight: bold;">OFFICIAL STAFF LEAVE MANAGEMENT REPORT</p>
            <p style="margin: 0; font-size: 11px; color: #444;">Generated Date: <?= date('d M Y, h:i A') ?> | Generated By: <?= htmlspecialchars($_SESSION['name'] ?? 'System Administrator') ?></p>
        </div>

        <div class="welcome-banner d-flex justify-content-between align-items-center flex-wrap gap-3 no-print">
            <div>
                <h4 class="fw-bold mb-1">
                    <?= getFriendlyGreeting() ?>, <?= htmlspecialchars($_SESSION['name']) ?>!
                </h4>
                <p class="mb-0 text-white-50">
                    Welcome to the Kolej UNIKOP Leave Portal. Have a productive day ahead!
                </p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm fs-6">
                    <i class="fa-solid fa-id-badge me-1 text-primary"></i> <?= htmlspecialchars($_SESSION['staff_id']) ?>
                </span>
                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill shadow-sm fs-6">
                    <i class="fa-solid fa-shield-halved me-1"></i> <?= strtoupper($_SESSION['role']) ?>
                </span>
            </div>
        </div>

        <?php if ($view_page === 'profile'): ?>
            <!-- USER PROFILE PAGE -->
            <div class="row justify-content-center">
                <div class="col-lg-4 col-md-5">
                    <div class="card card-dashboard p-4 text-center mb-4">
                        <div class="profile-avatar">
                            <?= strtoupper(substr($user_data['name'], 0, 1)) ?>
                        </div>
                        <h5 class="fw-bold mb-1"><?= htmlspecialchars($user_data['name']) ?></h5>
                        <p class="text-muted small mb-2"><?= htmlspecialchars($user_data['position']) ?></p>
                        <span class="badge bg-dark text-white rounded-pill px-3 py-2 w-auto mx-auto border mb-3">
                            <i class="fa-solid fa-id-badge me-1"></i> <?= htmlspecialchars($user_data['staff_id']) ?>
                        </span>
                        
                        <div class="border-top pt-3 text-start small">
                            <div class="d-flex justify-content-between py-1">
                                <span class="text-muted">Department:</span>
                                <strong class="text-capitalize"><?= htmlspecialchars($user_data['department']) ?></strong>
                            </div>
                            <?php if (!empty($user_data['school'])): ?>
                            <div class="d-flex justify-content-between py-1">
                                <span class="text-muted">School:</span>
                                <strong><?= htmlspecialchars($user_data['school']) ?></strong>
                            </div>
                            <?php endif; ?>
                            <div class="d-flex justify-content-between py-1">
                                <span class="text-muted">Access Role:</span>
                                <span class="badge bg-warning text-dark"><?= strtoupper($user_data['role']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8 col-md-7">
                    <div class="card card-dashboard p-4 mb-4">
                        <h5 class="fw-bold mb-3"><i class="fa-solid fa-user-pen text-primary me-2"></i>Update Personal Information</h5>
                        <form method="POST" action="">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Staff ID</label>
                                    <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($user_data['staff_id']) ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Full Name</label>
                                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user_data['name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Official Email</label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user_data['email']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Position / Title</label>
                                    <input type="text" name="position" class="form-control" value="<?= htmlspecialchars($user_data['position']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Department</label>
                                    <select name="department" id="prof_department" class="form-select" onchange="toggleSchoolField('prof')" required>
                                        <?php 
                                        $depts = ['academic', 'corporate office', 'finance', 'hostel', 'human resource', 'logistic', 'quality assurance', 'registry', 'student affairs', 'library'];
                                        foreach($depts as $d):
                                            $sel = ($user_data['department'] === $d) ? 'selected' : '';
                                        ?>
                                            <option value="<?= $d ?>" <?= $sel ?>><?= ucwords($d) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6" id="prof_school_box" style="<?= ($user_data['department'] === 'academic') ? '' : 'display:none;' ?>">
                                    <label class="form-label fw-semibold text-primary">School / Faculty</label>
                                    <select name="school" id="prof_school" class="form-select border-primary">
                                        <?php 
                                        $schools = ['School of Science and Technology', 'School of Management and Accounting', 'School of Investigation and Enforcement'];
                                        foreach($schools as $sch):
                                            $sel_sch = ($user_data['school'] === $sch) ? 'selected' : '';
                                        ?>
                                            <option value="<?= $sch ?>" <?= $sel_sch ?>><?= $sch ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" name="btn_update_profile" class="btn btn-unikop mt-4 px-4">
                                <i class="fa-solid fa-save me-1"></i> Save Changes
                            </button>
                        </form>
                    </div>

                    <div class="card card-dashboard p-4">
                        <h5 class="fw-bold mb-3"><i class="fa-solid fa-shield-halved text-danger me-2"></i>Change Password</h5>
                        <form method="POST" action="">
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold">Current Password</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">New Password</label>
                                    <input type="password" name="new_password" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>
                            </div>
                            <button type="submit" name="btn_change_password" class="btn btn-outline-danger mt-4 px-4">
                                <i class="fa-solid fa-key me-1"></i> Update Password
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        <?php elseif ($view_page === 'staff_directory' && $_SESSION['role'] === 'admin'): ?>
            <!-- ================= ADMIN: STAFF DIRECTORY PAGE ================= -->
            <div class="card card-dashboard p-4">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <div>
                        <h4 class="fw-bold mb-0"><i class="fa-solid fa-id-card text-primary me-2"></i>Staff Directory & Information</h4>
                        <p class="text-muted small mb-0">View complete details, departments, and leave usage for all registered staff.</p>
                    </div>
                    <button onclick="window.print()" class="btn btn-unikop rounded-pill px-4 no-print">
                        <i class="fa-solid fa-print me-1"></i> Print Staff List
                    </button>
                </div>

                <!-- Carian Staf -->
                <div class="row mb-3 no-print">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                            <input type="text" id="staffSearchInput" class="form-control" placeholder="Search staff by Name, ID, or Department..." onkeyup="filterStaffTable()">
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle" id="staffDirectoryTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Staff Details</th>
                                <th>Staff ID</th>
                                <th>Department & School</th>
                                <th>Role</th>
                                <th>Total Days Taken</th>
                                <th class="text-center no-print">Action / View</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $all_staff = $conn->query("SELECT * FROM users ORDER BY name ASC");
                            if ($all_staff && $all_staff->num_rows > 0):
                                while ($stf = $all_staff->fetch_assoc()):
                                    // Calculate Total Approved Leave Days
                                    $stf_id = $stf['staff_id'];
                                    $stmt_calc = $conn->prepare("SELECT SUM(total_days) as total_taken FROM leave_applications WHERE staff_id = ? AND status = 'Approved'");
                                    $stmt_calc->bind_param("s", $stf_id);
                                    $stmt_calc->execute();
                                    $taken_days = $stmt_calc->get_result()->fetch_assoc()['total_taken'] ?? 0;
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="staff-avatar-sm">
                                            <?= strtoupper(substr($stf['name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <strong class="d-block text-dark"><?= htmlspecialchars($stf['name']) ?></strong>
                                            <small class="text-muted"><i class="fa-regular fa-envelope me-1"></i><?= htmlspecialchars($stf['email']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($stf['staff_id']) ?></span></td>
                                <td>
                                    <strong class="text-capitalize"><?= htmlspecialchars($stf['position']) ?></strong><br>
                                    <small class="text-muted text-capitalize"><?= htmlspecialchars($stf['department']) ?></small>
                                    <?php if (!empty($stf['school'])): ?>
                                        <br><small class="text-primary"><i class="fa-solid fa-graduation-cap me-1"></i><?= htmlspecialchars($stf['school']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($stf['role'] === 'admin'): ?>
                                        <span class="badge bg-warning text-dark"><i class="fa-solid fa-user-shield me-1"></i>ADMIN</span>
                                    <?php else: ?>
                                        <span class="badge bg-info text-dark"><i class="fa-solid fa-user me-1"></i>STAFF</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="fw-bold text-danger"><?= $taken_days ?> Days Taken</span>
                                </td>
                                <td class="text-center no-print">
                                    <button class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#staffModal<?= $stf['id'] ?>">
                                        <i class="fa-solid fa-eye me-1"></i> View Profile
                                    </button>

                                    <!-- MODAL MAKLUAMAT TERPERINCI STAFF -->
                                    <div class="modal fade text-start" id="staffModal<?= $stf['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-lg modal-dialog-centered">
                                            <div class="modal-content" style="border-radius: 20px;">
                                                <div class="modal-header bg-navy text-white" style="background: var(--unikop-navy); color:white; border-top-left-radius: 20px; border-top-right-radius: 20px;">
                                                    <h5 class="modal-title text-white fw-bold"><i class="fa-solid fa-user-gear me-2"></i>Staff Profile & Information</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="row align-items-center mb-4">
                                                        <div class="col-md-3 text-center">
                                                            <div class="profile-avatar mb-0" style="width: 80px; height: 80px; font-size: 2.2rem;">
                                                                <?= strtoupper(substr($stf['name'], 0, 1)) ?>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-9">
                                                            <h5 class="fw-bold mb-1"><?= htmlspecialchars($stf['name']) ?></h5>
                                                            <p class="text-muted mb-1"><i class="fa-solid fa-briefcase me-1"></i> <?= htmlspecialchars($stf['position']) ?></p>
                                                            <span class="badge bg-primary me-1"><i class="fa-solid fa-id-badge me-1"></i> <?= htmlspecialchars($stf['staff_id']) ?></span>
                                                            <span class="badge bg-dark text-white"><i class="fa-regular fa-envelope me-1"></i> <?= htmlspecialchars($stf['email']) ?></span>
                                                        </div>
                                                    </div>

                                                    <h6 class="fw-bold border-bottom pb-2 text-primary"><i class="fa-solid fa-building me-1"></i> Organizational Details</h6>
                                                    <div class="row g-2 mb-4">
                                                        <div class="col-6"><span class="text-muted">Department:</span></div>
                                                        <div class="col-6"><strong class="text-capitalize"><?= htmlspecialchars($stf['department']) ?></strong></div>
                                                        <?php if (!empty($stf['school'])): ?>
                                                        <div class="col-6"><span class="text-muted">School / Faculty:</span></div>
                                                        <div class="col-6"><strong><?= htmlspecialchars($stf['school']) ?></strong></div>
                                                        <?php endif; ?>
                                                        <div class="col-6"><span class="text-muted">Role Privilege:</span></div>
                                                        <div class="col-6"><span class="badge bg-warning text-dark"><?= strtoupper($stf['role']) ?></span></div>
                                                    </div>

                                                    <h6 class="fw-bold border-bottom pb-2 text-danger"><i class="fa-solid fa-calendar-check me-1"></i> Approved Leave Summary</h6>
                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-bordered mb-0">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th>Leave Type</th>
                                                                    <th>Max Limit</th>
                                                                    <th>Approved Days</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php 
                                                                foreach ($leave_type_limits as $lt_name => $lt_max):
                                                                    $stmt_l_user = $conn->prepare("SELECT SUM(total_days) as u_days FROM leave_applications WHERE staff_id = ? AND leave_type = ? AND status = 'Approved'");
                                                                    $stmt_l_user->bind_param("ss", $stf['staff_id'], $lt_name);
                                                                    $stmt_l_user->execute();
                                                                    $used_u = $stmt_l_user->get_result()->fetch_assoc()['u_days'] ?? 0;
                                                                ?>
                                                                <tr>
                                                                    <td><?= $lt_name ?></td>
                                                                    <td><?= $lt_max ?> Days</td>
                                                                    <td><strong class="<?= ($used_u > 0) ? 'text-danger' : 'text-success' ?>"><?= $used_u ?> Days</strong></td>
                                                                </tr>
                                                                <?php endforeach; ?>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No staff members found in the system.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php else: ?>

            <?php if ($_SESSION['role'] === 'staff'): ?>
                <!-- STAFF DASHBOARD -->
                <?php
                $staff_id = $_SESSION['staff_id'];
                
                $used_by_type = [];
                $stmt_sum = $conn->prepare("SELECT leave_type, SUM(total_days) AS used FROM leave_applications WHERE staff_id = ? AND status = 'Approved' GROUP BY leave_type");
                if ($stmt_sum) {
                    $stmt_sum->bind_param("s", $staff_id);
                    $stmt_sum->execute();
                    $res_sum = $stmt_sum->get_result();
                    while ($row = $res_sum->fetch_assoc()) {
                        $used_by_type[$row['leave_type']] = $row['used'];
                    }
                }

                $card_styles = [
                    'Annual Leave'              => ['icon' => 'fa-calendar-check', 'color' => 'primary'],
                    'Medical Leave'             => ['icon' => 'fa-notes-medical',  'color' => 'danger'],
                    'Hospitalization Leave'     => ['icon' => 'fa-hospital-user',  'color' => 'warning'],
                    'Replacement Leave'         => ['icon' => 'fa-arrows-rotate',  'color' => 'info'],
                    'Compassionate Leave'       => ['icon' => 'fa-heart-pulse',    'color' => 'danger'],
                    'Maternity/Paternity Leave' => ['icon' => 'fa-baby-carriage',  'color' => 'success'],
                    'Unrecorded Leave'          => ['icon' => 'fa-clipboard-list', 'color' => 'secondary'],
                    'Unpaid Leave'              => ['icon' => 'fa-wallet',         'color' => 'dark']
                ];

                $stmt_pend = $conn->prepare("SELECT COUNT(*) AS total_pend FROM leave_applications WHERE staff_id = ? AND status = 'Pending'");
                $stmt_pend->bind_param("s", $staff_id);
                $stmt_pend->execute();
                $pending_count = $stmt_pend->get_result()->fetch_assoc()['total_pend'] ?? 0;
                ?>

                <!-- LEAVE BALANCE SUMMARY STATS -->
                <div class="row g-3 mb-4 no-print">
                    <div class="col-12">
                        <h6 class="fw-bold text-muted uppercase small mb-0"><i class="fa-solid fa-chart-pie me-1"></i> Your Leave Balances</h6>
                    </div>
                    <?php foreach ($leave_type_limits as $type => $max_limit): 
                        $used = $used_by_type[$type] ?? 0;
                        $balance = $max_limit - $used;
                        $style = $card_styles[$type] ?? ['icon' => 'fa-calendar', 'color' => 'secondary'];
                    ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="stat-card">
                            <div class="stat-icon bg-<?= $style['color'] ?> bg-opacity-10 text-<?= $style['color'] ?>">
                                <i class="fa-solid <?= $style['icon'] ?>"></i>
                            </div>
                            <div class="text-truncate">
                                <span class="text-muted small d-block fw-semibold text-truncate" title="<?= $type ?>"><?= $type ?></span>
                                <h5 class="fw-extrabold mb-0 text-<?= $style['color'] ?>"><?= $balance ?> <small class="fs-6 text-muted font-normal">/ <?= $max_limit ?> Days</small></h5>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="row g-4">
                    <!-- LEAVE APPLICATION FORM -->
                    <div class="col-lg-5 no-print">
                        <div class="card card-dashboard p-4">
                            <h5 class="fw-bold mb-1"><i class="fa-regular fa-paper-plane text-primary me-2"></i>Apply for Leave</h5>
                            <p class="text-muted small mb-3">Please complete the form below to submit your leave request.</p>
                            
                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Leave Type</label>
                                    <select name="leave_type" class="form-select" required>
                                        <?php foreach ($leave_type_limits as $type => $max_limit): 
                                            $used = $used_by_type[$type] ?? 0;
                                            $bal = $max_limit - $used;
                                        ?>
                                            <option value="<?= $type ?>"><?= $type ?> (<?= $bal ?> Days Available)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label fw-semibold">Start Date</label>
                                        <input type="date" name="start_date" class="form-control" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-semibold">End Date</label>
                                        <input type="date" name="end_date" class="form-control" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Supporting Document <small class="text-muted">(Optional / MC)</small></label>
                                    <input type="file" name="mc_file" class="form-control" accept=".pdf, .png, .jpg, .jpeg">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Reason for Leave</label>
                                    <textarea name="remarks" class="form-control" rows="2" placeholder="Briefly state your reason..."></textarea>
                                </div>
                                <label class="form-label fw-semibold text-danger"><i class="fa-solid fa-phone me-1"></i> Emergency Contact Details</label>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <input type="text" name="emergency_name" class="form-control form-control-sm" placeholder="Contact Person Name" required>
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="emergency_phone" class="form-control form-control-sm" placeholder="Phone Number" required>
                                    </div>
                                </div>
                                <button type="submit" name="btn_apply_leave" class="btn btn-unikop w-100 py-3">
                                    <i class="fa-solid fa-paper-plane me-1"></i> Submit Leave Request
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- LEAVE APPLICATION HISTORY TABLE -->
                    <div class="col-lg-7 w-100-print">
                        <div class="card card-dashboard p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>My Leave Applications</h5>
                                    <small class="text-muted">Track the status of your submitted requests</small>
                                </div>
                                
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-warning text-dark no-print"><i class="fa-solid fa-hourglass-half me-1"></i> Pending: <?= $pending_count ?></span>
                                    <button onclick="window.print()" class="btn btn-sm btn-unikop rounded-pill px-3 no-print">
                                        <i class="fa-solid fa-print me-1"></i> Print Summary
                                    </button>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Leave Type</th>
                                            <th>Dates</th>
                                            <th>Attachment</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $stmt_hist = $conn->prepare("SELECT * FROM leave_applications WHERE staff_id = ? ORDER BY id DESC");
                                        if ($stmt_hist) {
                                            $stmt_hist->bind_param("s", $_SESSION['staff_id']);
                                            $stmt_hist->execute();
                                            $res_hist = $stmt_hist->get_result();

                                            if ($res_hist->num_rows > 0):
                                                while ($r = $res_hist->fetch_assoc()):
                                                    $badge = ($r['status'] === 'Approved') ? 'bg-success' : (($r['status'] === 'Rejected') ? 'bg-danger' : 'bg-warning text-dark');
                                            ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($r['leave_type']) ?></strong></td>
                                                <td><small><?= $r['start_date'] ?> ~ <?= $r['end_date'] ?></small></td>
                                                <td>
                                                    <?php if(!empty($r['mc_file'])): ?>
                                                        <a href="uploads/<?= $r['mc_file'] ?>" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill no-print"><i class="fa-solid fa-file-pdf"></i> View</a>
                                                        <span class="d-none d-print-inline text-success">Attached</span>
                                                    <?php else: ?>
                                                        <span class="text-muted small">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><span class="badge <?= $badge ?> rounded-pill px-3 py-2"><?= $r['status'] ?></span></td>
                                            </tr>
                                            <?php endwhile; else: ?>
                                            <tr><td colspan="4" class="text-center text-muted py-4">No leave applications submitted yet.</td></tr>
                                            <?php endif; 
                                        } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <!-- ADMIN DASHBOARD -->
                <div class="card card-dashboard p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h5 class="fw-bold mb-0"><i class="fa-solid fa-list-check text-primary me-2"></i>Leave Requests Management Board</h5>
                            <p class="text-muted small mb-0">Review, approve, or reject staff leave applications.</p>
                        </div>
                        
                        <button onclick="window.print()" class="btn btn-unikop rounded-pill px-4 no-print">
                            <i class="fa-solid fa-print me-1"></i> Print Overall Report
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Staff ID</th>
                                    <th>Leave Type</th>
                                    <th>Dates</th>
                                    <th>Duration</th>
                                    <th>Attachment</th>
                                    <th>Status</th>
                                    <th class="text-center no-print">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $res_adm = $conn->query("SELECT * FROM leave_applications ORDER BY id DESC");
                                if ($res_adm && $res_adm->num_rows > 0):
                                    while ($r = $res_adm->fetch_assoc()):
                                        $badge = ($r['status'] === 'Approved') ? 'bg-success' : (($r['status'] === 'Rejected') ? 'bg-danger' : 'bg-warning text-dark');
                                ?>
                                <tr>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($r['staff_id']) ?></span></td>
                                    <td><strong><?= htmlspecialchars($r['leave_type']) ?></strong></td>
                                    <td><small><?= $r['start_date'] ?> / <?= $r['end_date'] ?></small></td>
                                    <td><?= $r['total_days'] ?> Day(s)</td>
                                    <td>
                                        <?php if(!empty($r['mc_file'])): ?>
                                            <a href="uploads/<?= $r['mc_file'] ?>" target="_blank" class="btn btn-sm btn-danger rounded-pill px-2 py-1 no-print"><i class="fa-solid fa-file-pdf me-1"></i> Doc</a>
                                            <span class="d-none d-print-inline text-success">Attached</span>
                                        <?php else: ?>
                                            <span class="text-muted small">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?= $badge ?> rounded-pill px-3 py-2"><?= $r['status'] ?></span></td>
                                    <td class="text-center no-print">
                                        <?php if ($r['status'] === 'Pending'): ?>
                                            <a href="index.php?action=approve&id=<?= $r['id'] ?>" class="btn btn-sm btn-success rounded-pill px-3 me-1"><i class="fa-solid fa-check me-1"></i> Approve</a>
                                            <a href="index.php?action=reject&id=<?= $r['id'] ?>" class="btn btn-sm btn-danger rounded-pill px-3"><i class="fa-solid fa-xmark me-1"></i> Reject</a>
                                        <?php else: ?>
                                            <span class="text-muted small"><i class="fa-solid fa-lock me-1"></i> Processed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">No staff leave applications found in system.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        <?php endif; ?>

    </div>
<?php endif; ?>

<!-- JS Dependencies -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
function toggleSchoolField(prefix) {
    const deptSelect = document.getElementById(prefix + '_department');
    const schoolBox = document.getElementById(prefix + '_school_box');
    const schoolSelect = document.getElementById(prefix + '_school');

    if (deptSelect && deptSelect.value === 'academic') {
        schoolBox.style.display = 'block';
        schoolSelect.setAttribute('required', 'required');
    } else if (schoolBox) {
        schoolBox.style.display = 'none';
        schoolSelect.removeAttribute('required');
        schoolSelect.value = '';
    }
}

function filterStaffTable() {
    var input, filter, table, tr, td, i, txtValue;
    input = document.getElementById("staffSearchInput");
    filter = input.value.toUpperCase();
    table = document.getElementById("staffDirectoryTable");
    tr = table.getElementsByTagName("tr");

    for (i = 1; i < tr.length; i++) {
        tr[i].style.display = "none";
        td = tr[i].getElementsByTagName("td");
        for (var j = 0; j < td.length; j++) {
            if (td[j]) {
                txtValue = td[j].textContent || td[j].innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                    break;
                }
            }
        }
    }
}
</script>

<?php if (!empty($swal_icon)): ?>
<script>
    Swal.fire({
        icon: '<?= $swal_icon ?>',
        title: '<?= $swal_title ?>',
        text: '<?= $swal_text ?>',
        confirmButtonColor: '#132143'
    });
</script>
<?php endif; ?>

</body>
</html>