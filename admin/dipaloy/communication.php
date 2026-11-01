<?php
include 'config.php';
include_once __DIR__ . '/gateway_helper.php';

if (!isset($_SESSION['dipaloy_admin_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

init_system_settings_table($conn);

// Handle AJAX Requests (Live Test SMS, Test SMTP, Balance Check)
if (isset($_REQUEST['ajax_action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_REQUEST['ajax_action'];

    if ($action === 'get_sms_balance') {
        $apiKey = trim($_GET['api_key'] ?? get_system_setting($conn, 'sms_api_key'));
        $res = check_bulksmsbd_balance($apiKey);
        echo json_encode($res);
        exit();
    }

    if ($action === 'test_sms') {
        $phone   = trim($_POST['phone'] ?? '');
        $message = trim($_POST['message'] ?? 'Bondhu Travel test SMS notification.');
        
        if (empty($phone)) {
            echo json_encode(['success' => false, 'message' => 'Please provide a valid test phone number.']);
            exit();
        }

        // Allow testing with temporary values from form if provided
        $apiKey   = trim($_POST['api_key'] ?? '');
        $senderId = trim($_POST['sender_id'] ?? '');
        $apiUrl   = trim($_POST['api_url'] ?? '');

        if (!empty($apiKey)) set_system_setting($conn, 'sms_api_key', $apiKey);
        if (!empty($senderId)) set_system_setting($conn, 'sms_sender_id', $senderId);
        if (!empty($apiUrl)) set_system_setting($conn, 'sms_api_url', $apiUrl);

        $res = send_resort_sms($conn, $phone, $message);
        echo json_encode($res);
        exit();
    }

    if ($action === 'test_smtp') {
        $to_email = trim($_POST['to_email'] ?? '');
        if (empty($to_email) || !filter_var($to_email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Please provide a valid recipient email address.']);
            exit();
        }

        $host       = trim($_POST['host'] ?? get_system_setting($conn, 'smtp_host'));
        $port       = (int)($_POST['port'] ?? get_system_setting($conn, 'smtp_port'));
        $encryption = trim($_POST['encryption'] ?? get_system_setting($conn, 'smtp_encryption'));
        $username   = trim($_POST['username'] ?? get_system_setting($conn, 'smtp_username'));
        $password   = trim($_POST['password'] ?? get_system_setting($conn, 'smtp_password'));
        $from_email = trim($_POST['from_email'] ?? get_system_setting($conn, 'smtp_from_email'));
        $from_name  = trim($_POST['from_name'] ?? get_system_setting($conn, 'smtp_from_name'));

        $subject   = "Bondhu Travel - SMTP Test Email (" . date('d M Y, h:i A') . ")";
        $html_body = "<div style='font-family:sans-serif;padding:24px;border:1px solid #e2e8f0;border-radius:12px;max-width:600px;margin:auto;background:#fff;'>
            <h2 style='color:#0f172a;margin-top:0;'>SMTP Configuration Test Succeeded!</h2>
            <p style='color:#334155;font-size:15px;line-height:1.6;'>This is an automated confirmation email sent via your configured SMTP mail server.</p>
            <div style='background:#f8fafc;padding:14px;border-radius:8px;font-size:13px;color:#475569;margin:18px 0;'>
                <strong>Server:</strong> {$host}:{$port} ({$encryption})<br>
                <strong>Sender:</strong> {$from_name} &lt;{$from_email}&gt;<br>
                <strong>Time:</strong> " . date('r') . "
            </div>
            <p style='color:#10b981;font-weight:700;margin:0;'>&check; Your resort admin email dispatch system is operational.</p>
        </div>";

        $logs = [];
        $result = send_smtp_socket_mail($host, $port, $encryption, $username, $password, $from_email, $from_name, $to_email, $subject, $html_body, $logs);

        echo json_encode([
            'success' => $result,
            'message' => $result ? 'Test email transmitted successfully!' : 'SMTP transmission failed. Review technical logs below.',
            'logs'    => $logs
        ]);
        exit();
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    exit();
}

$success = $_SESSION['success_msg'] ?? '';
$error   = $_SESSION['error_msg'] ?? '';
unset($_SESSION['success_msg'], $_SESSION['error_msg']);

// POST Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_sms_settings'])) {
        $sms_enabled  = isset($_POST['sms_enabled']) ? '1' : '0';
        $sms_provider = trim($_POST['sms_provider'] ?? 'bulksmsbd');
        $sms_api_key  = trim($_POST['sms_api_key'] ?? '');
        $sms_sender_id= trim($_POST['sms_sender_id'] ?? '');
        $sms_api_url  = trim($_POST['sms_api_url'] ?? 'http://bulksmsbd.net/api/smsapi');

        set_system_setting($conn, 'sms_enabled', $sms_enabled);
        set_system_setting($conn, 'sms_provider', $sms_provider);
        set_system_setting($conn, 'sms_api_key', $sms_api_key);
        set_system_setting($conn, 'sms_sender_id', $sms_sender_id);
        set_system_setting($conn, 'sms_api_url', $sms_api_url);

        $_SESSION['success_msg'] = "SMS Gateway configuration saved successfully!";
        header("Location: communication.php?tab=sms");
        exit();
    }

    if (isset($_POST['save_smtp_settings'])) {
        $smtp_enabled    = isset($_POST['smtp_enabled']) ? '1' : '0';
        $smtp_host       = trim($_POST['smtp_host'] ?? '');
        $smtp_port       = trim($_POST['smtp_port'] ?? '465');
        $smtp_encryption = trim($_POST['smtp_encryption'] ?? 'ssl');
        $smtp_username   = trim($_POST['smtp_username'] ?? '');
        $smtp_password   = trim($_POST['smtp_password'] ?? '');
        $smtp_from_email = trim($_POST['smtp_from_email'] ?? '');
        $smtp_from_name  = trim($_POST['smtp_from_name'] ?? '');
        $smtp_admin_email= trim($_POST['smtp_admin_email'] ?? '');

        set_system_setting($conn, 'smtp_enabled', $smtp_enabled);
        set_system_setting($conn, 'smtp_host', $smtp_host);
        set_system_setting($conn, 'smtp_port', $smtp_port);
        set_system_setting($conn, 'smtp_encryption', $smtp_encryption);
        set_system_setting($conn, 'smtp_username', $smtp_username);
        if (!empty($smtp_password)) {
            set_system_setting($conn, 'smtp_password', $smtp_password);
        }
        set_system_setting($conn, 'smtp_from_email', $smtp_from_email);
        set_system_setting($conn, 'smtp_from_name', $smtp_from_name);
        set_system_setting($conn, 'smtp_admin_email', $smtp_admin_email);

        $_SESSION['success_msg'] = "Email SMTP configuration saved successfully!";
        header("Location: communication.php?tab=email");
        exit();
    }

    if (isset($_POST['save_templates'])) {
        $sms_template         = trim($_POST['sms_template_confirmed'] ?? '');
        $sms_template_partial = trim($_POST['sms_template_partial_payment'] ?? '');
        $sms_template_full    = trim($_POST['sms_template_full_payment'] ?? '');
        $sms_template_refund  = trim($_POST['sms_template_refund'] ?? '');
        $smtp_subject         = trim($_POST['smtp_subject_confirmed'] ?? '');
        $smtp_template        = trim($_POST['smtp_template_confirmed'] ?? '');

        set_system_setting($conn, 'sms_template_confirmed', $sms_template);
        set_system_setting($conn, 'sms_template_partial_payment', $sms_template_partial);
        set_system_setting($conn, 'sms_template_full_payment', $sms_template_full);
        set_system_setting($conn, 'sms_template_refund', $sms_template_refund);
        set_system_setting($conn, 'smtp_subject_confirmed', $smtp_subject);
        set_system_setting($conn, 'smtp_template_confirmed', $smtp_template);

        $_SESSION['success_msg'] = "All notification templates saved successfully!";
        header("Location: communication.php?tab=templates");
        exit();
    }
}

// Current Values
$active_tab = $_GET['tab'] ?? 'sms';

$sms_enabled   = get_system_setting($conn, 'sms_enabled', '1');
$sms_provider  = get_system_setting($conn, 'sms_provider', 'bulksmsbd');
$sms_api_key   = get_system_setting($conn, 'sms_api_key', '4z7S4EpRSCfhzRCZaVht');
$sms_sender_id = get_system_setting($conn, 'sms_sender_id', 'Bondhu');
$sms_api_url   = get_system_setting($conn, 'sms_api_url', 'http://bulksmsbd.net/api/smsapi');
$sms_template  = get_system_setting($conn, 'sms_template_confirmed', '');
$sms_template_partial = get_system_setting($conn, 'sms_template_partial_payment', '');
$sms_template_full    = get_system_setting($conn, 'sms_template_full_payment', '');
$sms_template_refund  = get_system_setting($conn, 'sms_template_refund', '');

$smtp_enabled    = get_system_setting($conn, 'smtp_enabled', '0');
$smtp_host       = get_system_setting($conn, 'smtp_host', 'mail.bondhutravel.com');
$smtp_port       = get_system_setting($conn, 'smtp_port', '465');
$smtp_encryption = get_system_setting($conn, 'smtp_encryption', 'ssl');
$smtp_username   = get_system_setting($conn, 'smtp_username', 'booking@bondhutravel.com');
$smtp_password   = get_system_setting($conn, 'smtp_password', '');
$smtp_from_email = get_system_setting($conn, 'smtp_from_email', 'booking@bondhutravel.com');
$smtp_from_name  = get_system_setting($conn, 'smtp_from_name', 'Bondhu Travel');
$smtp_admin_email= get_system_setting($conn, 'smtp_admin_email', 'admin@bondhutravel.com');
$smtp_subject    = get_system_setting($conn, 'smtp_subject_confirmed', '');
$smtp_template   = get_system_setting($conn, 'smtp_template_confirmed', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS & Email SMTP Setup | Bondhu Travel</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #2563eb;
            --primary-light: #eff6ff;
            --primary-hover: #1d4ed8;
            --dark: #0f172a;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-300: #cbd5e1;
            --slate-400: #94a3b8;
            --slate-500: #64748b;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-800: #1e293b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --shadow-subtle: 0 1px 3px rgba(0,0,0,0.05);
            --shadow-card: 0 4px 20px -2px rgba(15,23,42,0.06);
            --radius-md: 12px;
            --radius-lg: 16px;
        }

        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            background: #f8fafc;
            color: var(--slate-800);
        }

        .comm-page-container {
            max-width: 1280px;
            margin: 0 auto;
            width: 100%;
        }

        .page-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            gap: 16px;
            flex-wrap: wrap;
        }

        .header-title-area h1 {
            font-size: 26px;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 6px 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-title-area p {
            color: var(--slate-500);
            font-size: 14px;
            margin: 0;
        }

        /* Status Cards Strip */
        .gateway-status-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
            margin-bottom: 26px;
        }

        .status-box-card {
            background: #fff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            padding: 20px;
            box-shadow: var(--shadow-subtle);
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .status-box-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .status-box-icon.sms {
            background: #eff6ff;
            color: var(--primary);
        }

        .status-box-icon.email {
            background: #f0fdf4;
            color: var(--success);
        }

        .status-box-details {
            flex-grow: 1;
            min-width: 0;
        }

        .status-box-label {
            font-size: 12px;
            font-weight: 700;
            color: var(--slate-500);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .status-box-val {
            font-size: 18px;
            font-weight: 800;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .badge-pill {
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 20px;
            text-transform: uppercase;
        }

        .badge-pill.active {
            background: #dcfce7;
            color: #15803d;
        }

        .badge-pill.disabled {
            background: #f1f5f9;
            color: #64748b;
        }

        /* Navigation Tabs */
        .comm-tabs-nav {
            display: flex;
            gap: 8px;
            border-bottom: 2px solid var(--slate-200);
            margin-bottom: 24px;
        }

        .comm-tab-btn {
            background: none;
            border: none;
            padding: 12px 20px;
            font-size: 15px;
            font-weight: 700;
            color: var(--slate-500);
            cursor: pointer;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            font-family: inherit;
        }

        .comm-tab-btn:hover {
            color: var(--primary);
        }

        .comm-tab-btn.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        /* Two-Column Form & Test Box Layout */
        .comm-grid-split {
            display: grid;
            grid-template-columns: 1.6fr 1.1fr;
            gap: 24px;
            align-items: start;
        }

        .comm-card {
            background: #fff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-subtle);
            padding: 26px;
            margin-bottom: 24px;
        }

        .comm-card-title {
            font-size: 17px;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 18px 0;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--slate-100);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .comm-card-title span {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        /* Form elements */
        .form-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 700;
            color: var(--slate-700);
        }

        .form-group label small {
            font-weight: 500;
            color: var(--slate-400);
        }

        .form-control-wrap {
            position: relative;
        }

        .form-control-wrap i.prefix-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--slate-400);
            font-size: 14px;
            pointer-events: none;
        }

        .comm-input, .comm-select, .comm-textarea {
            width: 100%;
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            padding: 10px 14px;
            font-size: 14px;
            outline: none;
            transition: all 0.2s;
            font-family: inherit;
            color: var(--slate-800);
            background: #fff;
            box-sizing: border-box;
        }

        .form-control-wrap .comm-input {
            padding-left: 38px;
            padding-right: 40px;
        }

        .btn-toggle-eye {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--slate-400);
            cursor: pointer;
            padding: 4px;
            font-size: 14px;
        }

        .btn-toggle-eye:hover {
            color: var(--primary);
        }

        .comm-input:focus, .comm-select:focus, .comm-textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .comm-textarea {
            resize: vertical;
            min-height: 100px;
            font-family: inherit;
        }

        /* Toggle switch */
        .toggle-switch-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            margin-bottom: 20px;
        }

        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 48px;
            height: 26px;
            flex-shrink: 0;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: var(--slate-300);
            transition: .3s;
            border-radius: 34px;
        }

        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .3s;
            border-radius: 50%;
        }

        input:checked + .toggle-slider {
            background-color: var(--primary);
        }

        input:checked + .toggle-slider:before {
            transform: translateX(22px);
        }

        /* Buttons */
        .btn-submit-main {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 12px 24px;
            border-radius: var(--radius-md);
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-submit-main:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
        }

        .btn-secondary-action {
            background: var(--slate-100);
            color: var(--slate-700);
            border: 1px solid var(--slate-200);
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }

        .btn-secondary-action:hover {
            background: var(--slate-200);
            color: var(--dark);
        }

        /* Test Box Console */
        .test-box-card {
            background: #fff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--slate-200);
            box-shadow: var(--shadow-subtle);
            padding: 24px;
            position: sticky;
            top: 90px;
        }

        .test-box-head {
            font-size: 16px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .test-result-box {
            margin-top: 16px;
            padding: 12px 14px;
            border-radius: var(--radius-md);
            font-size: 13px;
            display: none;
            word-break: break-all;
        }

        .test-result-box.success {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            display: block;
        }

        .test-result-box.error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            display: block;
        }

        .console-log-area {
            background: #0f172a;
            color: #38bdf8;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12px;
            padding: 12px;
            border-radius: 8px;
            max-height: 220px;
            overflow-y: auto;
            margin-top: 12px;
            line-height: 1.5;
            display: none;
            white-space: pre-wrap;
        }

        /* Variables Helper Pill */
        .var-tags-cluster {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 8px;
        }

        .var-pill {
            background: var(--slate-100);
            color: var(--primary);
            font-family: monospace;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.15s;
            border: 1px solid var(--slate-200);
        }

        .var-pill:hover {
            background: #dbeafe;
            border-color: #93c5fd;
        }

        /* Alerts */
        .alert-success {
            background: #dcfce7;
            color: #15803d;
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Responsive Breakpoints */
        @media (max-width: 1024px) {
            .gateway-status-grid {
                grid-template-columns: 1fr;
            }

            .comm-grid-split {
                grid-template-columns: 1fr;
            }

            .test-box-card {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .page-header-row {
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
            }

            .header-title-area h1 {
                font-size: 21px;
            }

            .comm-card {
                padding: 18px 14px;
            }

            .form-row-2 {
                grid-template-columns: 1fr;
            }

            .comm-tabs-nav {
                overflow-x: auto;
                white-space: nowrap;
                -webkit-overflow-scrolling: touch;
            }

            .comm-tab-btn {
                padding: 10px 14px;
                font-size: 13.5px;
            }

            .btn-submit-main {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'header.php'; ?>

<div class="main">
    <div class="comm-page-container">

        <!-- Page Header -->
        <div class="page-header-row">
            <div class="header-title-area">
                <h1>
                    <i class="fa-solid fa-paper-plane" style="color: var(--primary);"></i>
                    SMS & Email Gateway Setup
                </h1>
                <p>Manage SMS provider credentials, SMTP server connection, and automated booking notifications</p>
            </div>
            <div>
                <a href="settings.php" class="btn-secondary-action">
                    <i class="fa-solid fa-arrow-left"></i> General Settings
                </a>
            </div>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert-error" style="background:#fee2e2;color:#dc2626;padding:14px 18px;border-radius:12px;margin-bottom:20px;font-weight:600;">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Top Status Indicators -->
        <div class="gateway-status-grid">
            <div class="status-box-card">
                <div class="status-box-icon sms">
                    <i class="fa-solid fa-comment-sms"></i>
                </div>
                <div class="status-box-details">
                    <div class="status-box-label">SMS Gateway</div>
                    <div class="status-box-val">
                        <span>BulkSMSBD</span>
                        <span class="badge-pill <?= $sms_enabled == '1' ? 'active' : 'disabled' ?>">
                            <?= $sms_enabled == '1' ? 'Enabled' : 'Disabled' ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="status-box-card">
                <div class="status-box-icon email">
                    <i class="fa-solid fa-envelope-circle-check"></i>
                </div>
                <div class="status-box-details">
                    <div class="status-box-label">SMTP Email Server</div>
                    <div class="status-box-val">
                        <span style="font-size:15px;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($smtp_host) ?></span>
                        <span class="badge-pill <?= $smtp_enabled == '1' ? 'active' : 'disabled' ?>">
                            <?= $smtp_enabled == '1' ? 'Enabled' : 'Disabled' ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="comm-tabs-nav">
            <button type="button" class="comm-tab-btn <?= $active_tab === 'sms' ? 'active' : '' ?>" onclick="switchCommTab('sms')">
                <i class="fa-solid fa-mobile-screen"></i> SMS Gateway Configuration
            </button>
            <button type="button" class="comm-tab-btn <?= $active_tab === 'email' ? 'active' : '' ?>" onclick="switchCommTab('email')">
                <i class="fa-solid fa-server"></i> Email SMTP Configuration
            </button>
            <button type="button" class="comm-tab-btn <?= $active_tab === 'templates' ? 'active' : '' ?>" onclick="switchCommTab('templates')">
                <i class="fa-solid fa-file-lines"></i> Notification Templates
            </button>
        </div>

        <!-- ==============================================
             TAB 1: SMS CONFIGURATION & TEST
             ============================================== -->
        <div id="tabContent_sms" style="display: <?= $active_tab === 'sms' ? 'block' : 'none' ?>;">
            <div class="comm-grid-split">
                
                <!-- SMS Form -->
                <form method="POST">
                    <div class="comm-card">
                        <div class="comm-card-title">
                            <span><i class="fa-solid fa-sliders" style="color:var(--primary);"></i> SMS Gateway Credentials</span>
                        </div>

                        <div class="toggle-switch-wrap">
                            <label class="toggle-switch">
                                <input type="checkbox" name="sms_enabled" value="1" <?= $sms_enabled == '1' ? 'checked' : '' ?>>
                                <span class="toggle-slider"></span>
                            </label>
                            <div>
                                <strong style="display:block;font-size:14px;color:var(--dark);">Enable SMS Notifications</strong>
                                <small style="color:var(--slate-500);">Send real-time SMS messages when bookings are confirmed or updated</small>
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="form-group">
                                <label>SMS Provider</label>
                                <select name="sms_provider" class="comm-select">
                                    <option value="bulksmsbd" <?= $sms_provider === 'bulksmsbd' ? 'selected' : '' ?>>BulkSMSBD.net (Official Partner)</option>
                                    <option value="custom" <?= $sms_provider === 'custom' ? 'selected' : '' ?>>Custom HTTP GET/POST API</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Approved Sender ID / Masking <small style="color:var(--slate-500);">(Sender Name)</small></label>
                                <div class="form-control-wrap">
                                    <i class="fa-solid fa-id-badge prefix-icon"></i>
                                    <input type="text" name="sms_sender_id" id="sms_sender_id" class="comm-input" value="<?= htmlspecialchars($sms_sender_id) ?>" placeholder="e.g. Bondhu or 8809612345678" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>SMS Gateway API Key *</label>
                            <div class="form-control-wrap">
                                <i class="fa-solid fa-key prefix-icon"></i>
                                <input type="password" name="sms_api_key" id="sms_api_key" class="comm-input" value="<?= htmlspecialchars($sms_api_key) ?>" placeholder="Enter BulkSMSBD API Key" required>
                                <button type="button" class="btn-toggle-eye" onclick="togglePasswordVisibility('sms_api_key', this)" title="Show/Hide Key">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Gateway Endpoint URL</label>
                            <input type="text" name="sms_api_url" id="sms_api_url" class="comm-input" value="<?= htmlspecialchars($sms_api_url) ?>" placeholder="http://bulksmsbd.net/api/smsapi" required>
                        </div>

                        <button type="submit" name="save_sms_settings" class="btn-submit-main">
                            <i class="fa-solid fa-floppy-disk"></i> Save SMS Gateway Settings
                        </button>
                    </div>
                </form>

                <!-- SMS Live Test Box -->
                <div class="test-box-card">
                    <div class="test-box-head">
                        <i class="fa-solid fa-vial-circle-check" style="color:var(--primary);"></i>
                        Live SMS Test Tool
                    </div>
                    <p style="font-size:13px;color:var(--slate-500);margin-top:0;">Send a real test SMS message to verify gateway configuration and mobile delivery.</p>

                    <div class="form-group">
                        <label>Recipient Phone Number *</label>
                        <input type="text" id="test_sms_phone" class="comm-input" placeholder="e.g. 018XXXXXXXX or 88018XXXXXXXX">
                    </div>

                    <div class="form-group">
                        <label>Test Message Body</label>
                        <textarea id="test_sms_message" class="comm-textarea" rows="3">Bondhu Travel: This is a live SMS gateway test message from your Resort Admin dashboard.</textarea>
                    </div>

                    <button type="button" id="btnTestSms" class="btn-submit-main" style="width:100%;justify-content:center;" onclick="executeSmsTest()">
                        <i class="fa-solid fa-paper-plane"></i> Send Test SMS
                    </button>

                    <div id="smsTestResult" class="test-result-box"></div>
                </div>

            </div>
        </div>

        <!-- ==============================================
             TAB 2: EMAIL SMTP CONFIGURATION & TEST
             ============================================== -->
        <div id="tabContent_email" style="display: <?= $active_tab === 'email' ? 'block' : 'none' ?>;">
            <div class="comm-grid-split">
                
                <!-- SMTP Form -->
                <form method="POST">
                    <div class="comm-card">
                        <div class="comm-card-title">
                            <span><i class="fa-solid fa-envelope-open-text" style="color:var(--success);"></i> SMTP Mail Server Details</span>
                        </div>

                        <div class="toggle-switch-wrap">
                            <label class="toggle-switch">
                                <input type="checkbox" name="smtp_enabled" value="1" <?= $smtp_enabled == '1' ? 'checked' : '' ?>>
                                <span class="toggle-slider"></span>
                            </label>
                            <div>
                                <strong style="display:block;font-size:14px;color:var(--dark);">Enable Email Notifications</strong>
                                <small style="color:var(--slate-500);">Send branded HTML confirmation emails to guests and alerts to admin</small>
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="form-group">
                                <label>SMTP Host *</label>
                                <div class="form-control-wrap">
                                    <i class="fa-solid fa-server prefix-icon"></i>
                                    <input type="text" name="smtp_host" id="smtp_host" class="comm-input" value="<?= htmlspecialchars($smtp_host) ?>" placeholder="e.g. mail.bondhutravel.com or smtp.gmail.com" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>SMTP Port *</label>
                                <input type="number" name="smtp_port" id="smtp_port" class="comm-input" value="<?= htmlspecialchars($smtp_port) ?>" placeholder="465 (SSL) or 587 (TLS)" required>
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Encryption Protocol</label>
                                <select name="smtp_encryption" id="smtp_encryption" class="comm-select">
                                    <option value="ssl" <?= $smtp_encryption === 'ssl' ? 'selected' : '' ?>>SSL (Port 465 recommended)</option>
                                    <option value="tls" <?= $smtp_encryption === 'tls' ? 'selected' : '' ?>>TLS / STARTTLS (Port 587)</option>
                                    <option value="none" <?= $smtp_encryption === 'none' ? 'selected' : '' ?>>None (Port 25)</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Admin Notification Email</label>
                                <input type="email" name="smtp_admin_email" id="smtp_admin_email" class="comm-input" value="<?= htmlspecialchars($smtp_admin_email) ?>" placeholder="admin@bondhutravel.com">
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="form-group">
                                <label>SMTP Username / Email *</label>
                                <div class="form-control-wrap">
                                    <i class="fa-solid fa-user prefix-icon"></i>
                                    <input type="text" name="smtp_username" id="smtp_username" class="comm-input" value="<?= htmlspecialchars($smtp_username) ?>" placeholder="booking@bondhutravel.com" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>SMTP Password *</label>
                                <div class="form-control-wrap">
                                    <i class="fa-solid fa-lock prefix-icon"></i>
                                    <input type="password" name="smtp_password" id="smtp_password" class="comm-input" value="<?= htmlspecialchars($smtp_password) ?>" placeholder="Enter Mail Password">
                                    <button type="button" class="btn-toggle-eye" onclick="togglePasswordVisibility('smtp_password', this)" title="Show/Hide Password">
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="form-group">
                                <label>From Email Address *</label>
                                <input type="email" name="smtp_from_email" id="smtp_from_email" class="comm-input" value="<?= htmlspecialchars($smtp_from_email) ?>" placeholder="booking@bondhutravel.com" required>
                            </div>

                            <div class="form-group">
                                <label>From Display Name *</label>
                                <input type="text" name="smtp_from_name" id="smtp_from_name" class="comm-input" value="<?= htmlspecialchars($smtp_from_name) ?>" placeholder="Bondhu Travel Resort Bookings" required>
                            </div>
                        </div>

                        <button type="submit" name="save_smtp_settings" class="btn-submit-main">
                            <i class="fa-solid fa-floppy-disk"></i> Save SMTP Configuration
                        </button>
                    </div>
                </form>

                <!-- SMTP Live Test Box -->
                <div class="test-box-card">
                    <div class="test-box-head">
                        <i class="fa-solid fa-envelope-circle-check" style="color:var(--success);"></i>
                        Live SMTP Mail Test
                    </div>
                    <p style="font-size:13px;color:var(--slate-500);margin-top:0;">Send a real test email through your SMTP socket and inspect the server handshake transcript.</p>

                    <div class="form-group">
                        <label>Recipient Test Email *</label>
                        <input type="email" id="test_smtp_email" class="comm-input" placeholder="e.g. yourname@gmail.com" required>
                    </div>

                    <button type="button" id="btnTestSmtp" class="btn-submit-main" style="width:100%;justify-content:center;" onclick="executeSmtpTest()">
                        <i class="fa-solid fa-paper-plane"></i> Send Test Email
                    </button>

                    <div id="smtpTestResult" class="test-result-box"></div>
                    <div id="smtpConsoleLog" class="console-log-area"></div>
                </div>

            </div>
        </div>

        <!-- ==============================================
             TAB 3: NOTIFICATION TEMPLATES
             ============================================== -->
        <div id="tabContent_templates" style="display: <?= $active_tab === 'templates' ? 'block' : 'none' ?>;">
            <form method="POST">
                <!-- 1. Booking Confirmation SMS -->
                <div class="comm-card">
                    <div class="comm-card-title">
                        <span><i class="fa-solid fa-comment-dots" style="color:var(--primary);"></i> 1. Booking Confirmed SMS Template</span>
                    </div>
                    <p style="font-size:13px;color:var(--slate-500);margin-top:0;">Sent automatically when a reservation is confirmed by admin or created directly from the dashboard.</p>

                    <div class="form-group">
                        <label>SMS Message Body</label>
                        <textarea name="sms_template_confirmed" id="sms_template_confirmed" class="comm-textarea" rows="6"><?= htmlspecialchars($sms_template) ?></textarea>
                        
                        <div style="font-size:12px;color:var(--slate-500);margin-top:8px;">Available Variables (Click to insert):</div>
                        <div class="var-tags-cluster">
                            <span class="var-pill" onclick="insertVariable('sms_template_confirmed', '{customer_name}')">{customer_name}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_confirmed', '{booking_id}')">{booking_id}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_confirmed', '{resort_name}')">{resort_name}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_confirmed', '{checkin}')">{checkin}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_confirmed', '{checkout}')">{checkout}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_confirmed', '{total}')">{total}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_confirmed', '{advance}')">{advance}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_confirmed', '{due}')">{due}</span>
                        </div>
                    </div>
                </div>

                <!-- 2. Partial / Due Payment SMS -->
                <div class="comm-card">
                    <div class="comm-card-title">
                        <span><i class="fa-solid fa-file-invoice-dollar" style="color:#d97706;"></i> 2. Due / Partial Payment Received SMS Template</span>
                    </div>
                    <p style="font-size:13px;color:var(--slate-500);margin-top:0;">Sent when an installment or partial due payment is collected from the guest.</p>

                    <div class="form-group">
                        <label>SMS Message Body</label>
                        <textarea name="sms_template_partial_payment" id="sms_template_partial_payment" class="comm-textarea" rows="5"><?= htmlspecialchars($sms_template_partial) ?></textarea>
                        
                        <div style="font-size:12px;color:var(--slate-500);margin-top:8px;">Available Variables (Click to insert):</div>
                        <div class="var-tags-cluster">
                            <span class="var-pill" onclick="insertVariable('sms_template_partial_payment', '{customer_name}')">{customer_name}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_partial_payment', '{booking_id}')">{booking_id}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_partial_payment', '{resort_name}')">{resort_name}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_partial_payment', '{paid_amount}')">{paid_amount}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_partial_payment', '{advance}')">{advance}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_partial_payment', '{due}')">{due}</span>
                        </div>
                    </div>
                </div>

                <!-- 3. Full Payment SMS -->
                <div class="comm-card">
                    <div class="comm-card-title">
                        <span><i class="fa-solid fa-circle-check" style="color:var(--success);"></i> 3. Full Payment Completed SMS Template</span>
                    </div>
                    <p style="font-size:13px;color:var(--slate-500);margin-top:0;">Sent when the total reservation bill has been cleared in full (Remaining Due = ৳0).</p>

                    <div class="form-group">
                        <label>SMS Message Body</label>
                        <textarea name="sms_template_full_payment" id="sms_template_full_payment" class="comm-textarea" rows="5"><?= htmlspecialchars($sms_template_full) ?></textarea>
                        
                        <div style="font-size:12px;color:var(--slate-500);margin-top:8px;">Available Variables (Click to insert):</div>
                        <div class="var-tags-cluster">
                            <span class="var-pill" onclick="insertVariable('sms_template_full_payment', '{customer_name}')">{customer_name}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_full_payment', '{booking_id}')">{booking_id}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_full_payment', '{resort_name}')">{resort_name}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_full_payment', '{paid_amount}')">{paid_amount}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_full_payment', '{total}')">{total}</span>
                        </div>
                    </div>
                </div>

                <!-- 4. Refund Processed SMS -->
                <div class="comm-card">
                    <div class="comm-card-title">
                        <span><i class="fa-solid fa-rotate-left" style="color:#8b5cf6;"></i> 4. Refund Processed SMS Template</span>
                    </div>
                    <p style="font-size:13px;color:var(--slate-500);margin-top:0;">Sent automatically to the guest when an admin issues and confirms a refund.</p>

                    <div class="form-group">
                        <label>SMS Message Body</label>
                        <textarea name="sms_template_refund" id="sms_template_refund" class="comm-textarea" rows="5"><?= htmlspecialchars($sms_template_refund) ?></textarea>
                        
                        <div style="font-size:12px;color:var(--slate-500);margin-top:8px;">Available Variables (Click to insert):</div>
                        <div class="var-tags-cluster">
                            <span class="var-pill" onclick="insertVariable('sms_template_refund', '{customer_name}')">{customer_name}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_refund', '{booking_id}')">{booking_id}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_refund', '{resort_name}')">{resort_name}</span>
                            <span class="var-pill" onclick="insertVariable('sms_template_refund', '{refund_amount}')">{refund_amount}</span>
                        </div>
                    </div>
                </div>

                <!-- 5. Automated Email Confirmation -->
                <div class="comm-card">
                    <div class="comm-card-title">
                        <span><i class="fa-solid fa-envelope" style="color:var(--success);"></i> 5. Automated Email Confirmation Template</span>
                    </div>

                    <div class="form-group">
                        <label>Email Subject Line *</label>
                        <input type="text" name="smtp_subject_confirmed" class="comm-input" value="<?= htmlspecialchars($smtp_subject) ?>" placeholder="e.g. Your Resort Reservation #{booking_id} is Confirmed - Bondhu Travel" required>
                    </div>

                    <div class="form-group">
                        <label>Email HTML Body Template *</label>
                        <textarea name="smtp_template_confirmed" id="smtp_template_confirmed" class="comm-textarea" rows="10"><?= htmlspecialchars($smtp_template) ?></textarea>
                        
                        <div style="font-size:12px;color:var(--slate-500);margin-top:8px;">Available Variables (Click to insert):</div>
                        <div class="var-tags-cluster">
                            <span class="var-pill" onclick="insertVariable('smtp_template_confirmed', '{customer_name}')">{customer_name}</span>
                            <span class="var-pill" onclick="insertVariable('smtp_template_confirmed', '{booking_id}')">{booking_id}</span>
                            <span class="var-pill" onclick="insertVariable('smtp_template_confirmed', '{resort_name}')">{resort_name}</span>
                            <span class="var-pill" onclick="insertVariable('smtp_template_confirmed', '{checkin}')">{checkin}</span>
                            <span class="var-pill" onclick="insertVariable('smtp_template_confirmed', '{checkout}')">{checkout}</span>
                            <span class="var-pill" onclick="insertVariable('smtp_template_confirmed', '{total}')">{total}</span>
                            <span class="var-pill" onclick="insertVariable('smtp_template_confirmed', '{advance}')">{advance}</span>
                            <span class="var-pill" onclick="insertVariable('smtp_template_confirmed', '{due}')">{due}</span>
                        </div>
                    </div>

                    <button type="submit" name="save_templates" class="btn-submit-main" style="width:100%;justify-content:center;">
                        <i class="fa-solid fa-floppy-disk"></i> Save All Notification Templates
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
// Switch between tabs
function switchCommTab(tabName) {
    document.querySelectorAll('.comm-tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('[id^="tabContent_"]').forEach(el => el.style.display = 'none');

    const targetContent = document.getElementById('tabContent_' + tabName);
    if (targetContent) {
        targetContent.style.display = 'block';
    }

    // Update active button
    const buttons = document.querySelectorAll('.comm-tab-btn');
    if (tabName === 'sms' && buttons[0]) buttons[0].classList.add('active');
    if (tabName === 'email' && buttons[1]) buttons[1].classList.add('active');
    if (tabName === 'templates' && buttons[2]) buttons[2].classList.add('active');

    // Update URL query state without reload
    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    window.history.replaceState({}, '', url);
}

// Show/Hide password field
function togglePasswordVisibility(inputId, btnEl) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isPass = input.type === 'password';
    input.type = isPass ? 'text' : 'password';
    btnEl.innerHTML = isPass ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
}

// Click-to-insert variable into textarea
function insertVariable(textareaId, variable) {
    const area = document.getElementById(textareaId);
    if (!area) return;
    const start = area.selectionStart || 0;
    const end = area.selectionEnd || 0;
    const text = area.value;
    area.value = text.substring(0, start) + variable + text.substring(end);
    area.focus();
    area.selectionStart = area.selectionEnd = start + variable.length;
}

// Execute Live SMS Test
function executeSmsTest() {
    const phone = document.getElementById('test_sms_phone').value.trim();
    const message = document.getElementById('test_sms_message').value.trim();
    const btn = document.getElementById('btnTestSms');
    const resBox = document.getElementById('smsTestResult');

    if (!phone) {
        alert('Please enter a recipient phone number.');
        return;
    }

    const origBtnHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Sending Test SMS...';
    resBox.style.display = 'none';

    const formData = new FormData();
    formData.append('ajax_action', 'test_sms');
    formData.append('phone', phone);
    formData.append('message', message);
    formData.append('api_key', document.getElementById('sms_api_key').value);
    formData.append('sender_id', document.getElementById('sms_sender_id').value);
    formData.append('api_url', document.getElementById('sms_api_url').value);

    fetch('communication.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = origBtnHtml;
        resBox.style.display = 'block';

        if (data && data.success) {
            resBox.className = 'test-result-box success';
            resBox.innerHTML = '<i class="fa-solid fa-circle-check"></i> <strong>Success!</strong> SMS delivered to gateway.<br><small style="opacity:0.85;">' + (typeof data.response === 'string' ? data.response : JSON.stringify(data.response)) + '</small>';
        } else {
            resBox.className = 'test-result-box error';
            const detail = typeof data.response === 'string' ? data.response : JSON.stringify(data.response || data.raw || '');
            resBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> <strong>Failed:</strong> ' + (data.message || 'Unknown gateway error') + (detail ? '<br><small style="opacity:0.85;">' + detail + '</small>' : '');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = origBtnHtml;
        resBox.style.display = 'block';
        resBox.className = 'test-result-box error';
        resBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> Network request failed.';
    });
}

// Execute Live SMTP Test
function executeSmtpTest() {
    const toEmail = document.getElementById('test_smtp_email').value.trim();
    const btn = document.getElementById('btnTestSmtp');
    const resBox = document.getElementById('smtpTestResult');
    const logBox = document.getElementById('smtpConsoleLog');

    if (!toEmail) {
        alert('Please enter a recipient test email address.');
        return;
    }

    const origBtnHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Connecting to Mail Server...';
    resBox.style.display = 'none';
    logBox.style.display = 'none';
    logBox.innerText = '';

    const formData = new FormData();
    formData.append('ajax_action', 'test_smtp');
    formData.append('to_email', toEmail);
    formData.append('host', document.getElementById('smtp_host').value);
    formData.append('port', document.getElementById('smtp_port').value);
    formData.append('encryption', document.getElementById('smtp_encryption').value);
    formData.append('username', document.getElementById('smtp_username').value);
    formData.append('password', document.getElementById('smtp_password').value);
    formData.append('from_email', document.getElementById('smtp_from_email').value);
    formData.append('from_name', document.getElementById('smtp_from_name').value);

    fetch('communication.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = origBtnHtml;
        resBox.style.display = 'block';

        if (data.logs && data.logs.length > 0) {
            logBox.style.display = 'block';
            logBox.innerText = data.logs.join('\n');
        }

        if (data && data.success) {
            resBox.className = 'test-result-box success';
            resBox.innerHTML = '<i class="fa-solid fa-circle-check"></i> <strong>Success!</strong> ' + data.message;
        } else {
            resBox.className = 'test-result-box error';
            resBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> <strong>Failed:</strong> ' + data.message;
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = origBtnHtml;
        resBox.style.display = 'block';
        resBox.className = 'test-result-box error';
        resBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> Communication error connecting to server.';
    });
}
</script>

</body>
</html>