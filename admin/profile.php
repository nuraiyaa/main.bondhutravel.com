<?php
session_start();
include '../config/config.php';

/* LOGIN CHECK */
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$success_msg = "";
$error_msg = "";

/* SUBMIT PROFILE */
if (isset($_POST['update_profile'])) {
    $email = $mysqli->real_escape_string(trim($_POST['email']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($email)) {
        $error_msg = "Email cannot be empty!";
    } else {
        // Update email
        $update_email = $mysqli->query("UPDATE admin SET email='$email' WHERE id='$admin_id'");
        if ($update_email) {
            $_SESSION['admin'] = $email; // update session
            $success_msg = "Profile email updated successfully!";
        } else {
            $error_msg = "Error updating email: " . $mysqli->error;
        }

        // Update password if provided
        if (!empty($password)) {
            if ($password !== $confirm_password) {
                $error_msg = "Passwords do not match!";
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $update_pass = $mysqli->query("UPDATE admin SET password='$hashed' WHERE id='$admin_id'");
                if ($update_pass) {
                    $success_msg = "Profile updated successfully (including password)!";
                } else {
                    $error_msg = "Error updating password: " . $mysqli->error;
                }
            }
        }
    }
}

// Fetch current info
$admin_info = $mysqli->query("SELECT * FROM admin WHERE id='$admin_id'")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile - Bondhu Travel</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
        }

        .title-box h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            color: var(--dark);
            letter-spacing: -0.5px;
        }

        .title-box p {
            margin: 5px 0 0 0;
            font-size: 14px;
            color: var(--slate-600);
            font-weight: 500;
        }

        /* Profile Layout Grid */
        .profile-container {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            align-items: start;
        }

        @media (max-width: 768px) {
            .profile-container {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }

        /* Form card and details */
        .card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            margin-bottom: 35px;
            box-sizing: border-box;
        }

        .profile-avatar-large {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            font-weight: 800;
            margin: 0 auto 20px auto;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.25);
        }

        .profile-summary {
            text-align: center;
        }

        .profile-summary h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            color: var(--dark);
        }

        .profile-summary p {
            margin: 5px 0 0 0;
            font-size: 13.5px;
            color: var(--slate-600);
        }

        .profile-role-badge {
            display: inline-block;
            margin-top: 15px;
            padding: 6px 16px;
            border-radius: 30px;
            background: var(--primary-light);
            color: var(--primary);
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 1px solid rgba(37, 99, 235, 0.1);
        }

        /* Form Controls */
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 20px;
        }

        .form-group label {
            font-size: 12px;
            font-weight: 700;
            color: var(--slate-600);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control {
            padding: 12px 16px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
            background: var(--slate-50);
            font-family: inherit;
            font-size: 14px;
            color: var(--slate-800);
            outline: none;
            transition: all 0.25s ease;
            box-sizing: border-box;
            width: 100%;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
            background: #ffffff;
        }

        /* Buttons */
        .btn-submit {
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            color: #ffffff;
            padding: 12px 24px;
            border-radius: var(--radius-md);
            border: none;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
            transition: all 0.25s ease;
        }

        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.3);
            background: linear-gradient(135deg, var(--primary-hover), #172554);
        }

        .btn-submit:active {
            transform: scale(0.99);
        }

        /* Alerts */
        .alert {
            padding: 14px 20px;
            border-radius: var(--radius-md);
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid transparent;
        }

        .alert-success {
            background: var(--success-light);
            color: var(--success);
            border-color: rgba(16, 185, 129, 0.15);
        }

        .alert-danger {
            background: var(--danger-light);
            color: var(--danger);
            border-color: rgba(239, 68, 68, 0.15);
        }
    </style>
</head>
<body>

    <!-- SIDEBAR & HEADER -->
    <?php include 'sidebar.php'; ?>
    <?php include 'header.php'; ?>

    <div class="main">

        <!-- TITLE -->
        <div class="top-bar">
            <div class="title-box">
                <h2>Account Settings</h2>
                <p>Manage and update your administrator login profile</p>
            </div>
        </div>

        <!-- NOTIFICATION ALERTS -->
        <?php if(!empty($success_msg)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars($success_msg) ?></span>
            </div>
        <?php endif; ?>

        <?php if(!empty($error_msg)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($error_msg) ?></span>
            </div>
        <?php endif; ?>

        <div class="profile-container">

            <!-- LEFT SUMMARY SIDE -->
            <div class="card profile-summary">
                <div class="profile-avatar-large">
                    <?php 
                    $first_letter = strtoupper(substr($admin_info['email'], 0, 1));
                    echo $first_letter;
                    ?>
                </div>

                <h3><?= htmlspecialchars(ucfirst(explode('@', $admin_info['email'])[0])) ?></h3>
                <p><?= htmlspecialchars($admin_info['email']) ?></p>
                
                <span class="profile-role-badge">
                    <?= htmlspecialchars($admin_info['role'] == 'superadmin' ? 'Super Admin' : 'Staff Admin') ?>
                </span>
            </div>

            <!-- RIGHT EDIT FORM -->
            <div class="card">
                <h3 style="margin: 0 0 20px 0; font-size: 18px; font-weight: 800; border-bottom: 1px solid var(--slate-100); padding-bottom: 12px;">
                    Update Profile Details
                </h3>

                <form method="POST">
                    <div class="form-group">
                        <label for="email">Login Email Address</label>
                        <input type="email" name="email" id="email" class="form-control" value="<?= htmlspecialchars($admin_info['email']) ?>" required>
                    </div>

                    <div style="margin-top: 30px; border-top: 1px dashed var(--slate-200); padding-top: 20px;">
                        <h4 style="margin: 0 0 15px 0; font-size: 14.5px; font-weight: 800; color: var(--slate-700);">
                            Change Password (Leave blank to keep current)
                        </h4>
                        
                        <div class="form-group">
                            <label for="password">New Password</label>
                            <input type="password" name="password" id="password" class="form-control" placeholder="Enter new password">
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Retype new password">
                        </div>
                    </div>

                    <div style="margin-top: 30px; text-align: right;">
                        <button type="submit" name="update_profile" class="btn-submit">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>

        </div>

    </div>

</body>
</html>
