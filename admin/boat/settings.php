<?php
include "config.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}

$email = $_SESSION['admin'];
$msg = "";
$msg_type = "success";

// ===== UPDATE NAME =====
if(isset($_POST['update_name'])){
    $new_name = $conn->real_escape_string($_POST['name']);

    if($conn->query("UPDATE admin SET name='$new_name' WHERE email='$email'")){
        $_SESSION['admin_name'] = $new_name;
        $msg = "✅ Admin name updated successfully";
        $msg_type = "success";
    } else {
        $msg = "❌ Error updating name: " . $conn->error;
        $msg_type = "error";
    }
}

// ===== UPDATE EMAIL =====
if(isset($_POST['update_email'])){
    $new_email = $conn->real_escape_string($_POST['email']);

    if($conn->query("UPDATE admin SET email='$new_email' WHERE email='$email'")){
        $_SESSION['admin'] = $new_email;
        $email = $new_email;
        $msg = "✅ Email address updated successfully";
        $msg_type = "success";
    } else {
        $msg = "❌ Error updating email: " . $conn->error;
        $msg_type = "error";
    }
}

// ===== UPDATE PASSWORD =====
if(isset($_POST['update_password'])){
    $old = $_POST['old_password'];
    $new = $_POST['new_password'];

    $res = $conn->query("SELECT * FROM admin WHERE email='$email'");
    $user = $res->fetch_assoc();

    if($user && password_verify($old, $user['password'])){
        $newHash = password_hash($new, PASSWORD_DEFAULT);

        if($conn->query("UPDATE admin SET password='$newHash' WHERE email='$email'")){
            $msg = "✅ Password changed successfully";
            $msg_type = "success";
        } else {
            $msg = "❌ Error updating password: " . $conn->error;
            $msg_type = "error";
        }
    }else{
        $msg = "❌ Old password entered is incorrect";
        $msg_type = "error";
    }
}

// Get current name value
$adminNameVal = "";
$adminRes = $conn->query("SELECT name FROM admin WHERE email='$email'");
if($adminRes && $adminRes->num_rows > 0){
    $adminNameVal = $adminRes->fetch_assoc()['name'] ?? '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings - Admin Panel</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #0f172a;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-800: #1e293b;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
            --radius-md: 12px;
            --radius-lg: 16px;
        }

        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f4f7fa;
            color: var(--slate-800);
        }

        .content {
            margin-left: 270px;
            padding: 30px;
            width: calc(100% - 270px);
            box-sizing: border-box;
            overflow-x: hidden;
            transition: all 0.35s ease;
        }

        @media(max-width: 991px) {
            .content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
        }

        /* Page Header */
        .page-header {
            margin-bottom: 30px;
        }

        .page-header h2 {
            margin: 0;
            font-size: 26px;
            font-weight: 800;
            color: var(--dark);
        }

        .page-header p {
            margin: 5px 0 0 0;
            font-size: 14px;
            color: var(--slate-600);
        }

        /* Card panels */
        .card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 24px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--slate-200);
            margin-bottom: 24px;
            box-sizing: border-box;
            max-width: 600px;
        }

        .card-title {
            margin: 0 0 20px 0;
            font-size: 16px;
            font-weight: 700;
            color: var(--slate-800);
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid var(--slate-100);
            padding-bottom: 12px;
        }

        /* Form elements */
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 16px;
        }

        .form-group label {
            font-size: 12px;
            font-weight: 600;
            color: var(--slate-600);
        }

        .form-control {
            padding: 10px 14px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
            background: var(--slate-50);
            font-family: inherit;
            font-size: 14px;
            color: var(--slate-800);
            outline: none;
            transition: all 0.2s;
            box-sizing: border-box;
            width: 100%;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
            background: #ffffff;
        }

        /* Buttons */
        .btn {
            padding: 11px 20px;
            border-radius: var(--radius-md);
            border: none;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-primary {
            background: var(--primary);
            color: #ffffff;
        }

        .btn-primary:hover {
            background: var(--primary-hover);
        }

        /* Alerts */
        .alert {
            padding: 14px 20px;
            border-radius: var(--radius-md);
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 600;
            max-width: 600px;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
    </style>
</head>
<body>

    <!-- Sidebar and Header Inclusion -->
    <?php include "includes/sidebar.php"; ?>
    <?php include "includes/header.php"; ?>

    <div class="content">

        <!-- Page Header -->
        <div class="page-header">
            <h2>⚙️ Account Settings</h2>
            <p>Modify your administrator details, update email addresses, or change security passwords</p>
        </div>

        <!-- Alert Message Banner -->
        <?php if($msg){ ?>
            <div class="alert <?php echo ($msg_type == 'success') ? 'alert-success' : 'alert-error'; ?>">
                <i class="fas <?php echo ($msg_type == 'success') ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <span><?php echo $msg; ?></span>
            </div>
        <?php } ?>

        <!-- Admin Name Update Card -->
        <div class="card">
            <div class="card-title">
                <i class="fas fa-id-card text-primary"></i> Change Admin Display Name
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Administrator Name *</label>
                    <input type="text" name="name" class="form-control" placeholder="Enter full name" value="<?php echo htmlspecialchars($adminNameVal); ?>" required>
                </div>
                <button type="submit" name="update_name" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Display Name
                </button>
            </form>
        </div>

        <!-- Email Update Card -->
        <div class="card">
            <div class="card-title">
                <i class="fas fa-envelope text-primary"></i> Change Email Address
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" class="form-control" placeholder="admin@domain.com" value="<?php echo htmlspecialchars($email); ?>" required>
                </div>
                <button type="submit" name="update_email" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Email Address
                </button>
            </form>
        </div>

        <!-- Password Update Card -->
        <div class="card">
            <div class="card-title">
                <i class="fas fa-key text-primary"></i> Change Account Password
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Current Password *</label>
                    <input type="password" name="old_password" class="form-control" placeholder="••••••••" required>
                </div>
                <div class="form-group">
                    <label>New Password *</label>
                    <input type="password" name="new_password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" name="update_password" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Password
                </button>
            </form>
        </div>

    </div>
</body>
</html>