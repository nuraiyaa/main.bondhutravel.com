<?php
include 'config.php';

if(!isset($_SESSION['dipaloy_admin_id']) && !isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

$success = $_SESSION['success_msg'] ?? '';
$error = $_SESSION['error_msg'] ?? '';
unset($_SESSION['success_msg'], $_SESSION['error_msg']);

/*
|--------------------------------------------------------------------------
| CREATE COUPON
|--------------------------------------------------------------------------
*/
if (isset($_POST['add_coupon'])) {
    $code = strtoupper(trim($conn->real_escape_string($_POST['code'])));
    $type = $conn->real_escape_string($_POST['type']);
    $value = (float)$_POST['value'];
    $min_amount = (float)$_POST['min_amount'];
    $status = (int)$_POST['status'];

    if (empty($code) || $value <= 0) {
        $_SESSION['error_msg'] = "Coupon code and value are required.";
    } else {
        // Check if code exists
        $check = $conn->query("SELECT id FROM coupons WHERE code = '$code'");
        if ($check->num_rows > 0) {
            $_SESSION['error_msg'] = "Coupon code '$code' already exists.";
        } else {
            $stmt = $conn->prepare("INSERT INTO coupons (code, type, value, min_amount, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssddi", $code, $type, $value, $min_amount, $status);
            if ($stmt->execute()) {
                $_SESSION['success_msg'] = "Coupon '$code' added successfully!";
            } else {
                $_SESSION['error_msg'] = "Failed to create coupon: " . $conn->error;
            }
            $stmt->close();
        }
    }
    header("Location: coupons.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| TOGGLE COUPON STATUS
|--------------------------------------------------------------------------
*/
if (isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    $check = $conn->query("SELECT status FROM coupons WHERE id = $id");
    if ($row = $check->fetch_assoc()) {
        $new_status = $row['status'] == 1 ? 0 : 1;
        $conn->query("UPDATE coupons SET status = $new_status WHERE id = $id");
        $_SESSION['success_msg'] = "Coupon status updated.";
    }
    header("Location: coupons.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| DELETE COUPON
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM coupons WHERE id = $id");
    $_SESSION['success_msg'] = "Coupon deleted.";
    header("Location: coupons.php");
    exit();
}

// Fetch all coupons
$coupons = $conn->query("SELECT * FROM coupons ORDER BY id DESC");

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coupons - Bondhu Travel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            background: #f8fafc;
        }

        .page {
            padding: 30px;
        }

        .page-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            gap: 16px;
            flex-wrap: wrap;
        }

        .page-title h1 {
            font-size: 28px;
            color: #0f172a;
            font-weight: 800;
        }

        .page-title p {
            color: #64748b;
            margin-top: 6px;
        }

        .alert-success {
            background: #dcfce7;
            color: #15803d;
            padding: 16px;
            border-radius: 14px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            padding: 16px;
            border-radius: 14px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .btn-add {
            background: #2563eb;
            color: #fff;
            padding: 12px 20px;
            border-radius: 14px;
            text-decoration: none;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-add:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }

        .card {
            background: #fff;
            border-radius: 24px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.02);
            border: 1px solid #f1f5f9;
            margin-bottom: 30px;
        }

        table.modern-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        table.modern-table th {
            background: #f8fafc;
            padding: 16px 14px;
            font-size: 12px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #cbd5e1;
        }

        table.modern-table td {
            padding: 16px 14px;
            font-size: 14px;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        table.modern-table tr:hover {
            background: #f8fafc;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 700;
            gap: 6px;
        }

        .status-active {
            background: #dcfce7;
            color: #15803d;
        }

        .status-inactive {
            background: #fee2e2;
            color: #dc2626;
        }

        .actions {
            display: flex;
            gap: 8px;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            color: #fff;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .btn-toggle { background: #2563eb; }
        .btn-toggle:hover { background: #1d4ed8; }
        .btn-delete { background: #ef4444; }
        .btn-delete:hover { background: #dc2626; }

        /* MODAL STYLES */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(8px);
            align-items: center;
            justify-content: center;
            z-index: 10000;
            padding: 20px;
            overflow-y: auto;
        }

        .modal-content {
            background: #fff;
            border-radius: 24px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);
            overflow: hidden;
            animation: modalFadeIn 0.3s ease;
            margin: auto;
        }

        @keyframes modalFadeIn {
            from { transform: scale(0.95); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .modal-header {
            padding: 20px 24px;
            background: #0f172a;
            color: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 20px;
            font-weight: 700;
            margin: 0;
        }

        .close-btn {
            font-size: 24px;
            cursor: pointer;
            color: #94a3b8;
            transition: 0.2s;
        }

        .close-btn:hover { color: #fff; }

        .modal-body {
            padding: 24px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 14px;
            outline: none;
            transition: 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .modal-footer {
            padding: 16px 24px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #334155;
            border: none;
            padding: 10px 20px;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-submit {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-submit:hover { background: #1d4ed8; }

        @media (max-width: 768px) {
            .page {
                padding: 14px 4px;
            }
            .page-top {
                flex-direction: column;
                align-items: stretch;
                gap: 14px;
            }
            .page-title h1 {
                font-size: 22px;
            }
            .btn-add {
                width: 100%;
                justify-content: center;
            }
            .card {
                padding: 16px 12px;
                border-radius: 16px;
            }
            .modal-content {
                max-width: 100%;
                border-radius: 16px;
            }
            .modal-body {
                padding: 18px 16px;
            }
            .modal-footer {
                flex-direction: column;
            }
            .modal-footer button {
                width: 100%;
            }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>
    <?php include 'header.php'; ?>

    <div class="main">
        <div class="page">
            
            <div class="page-top">
                <div class="page-title">
                    <h1>Coupons</h1>
                    <p>Manage discounts, percentage-off campaigns, and booking coupons</p>
                </div>
                <button class="btn-add" onclick="openAddModal()">
                    <i class="fa-solid fa-plus"></i> Add Coupon
                </button>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="table-responsive">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>Coupon Code</th>
                                <th>Type</th>
                                <th>Value</th>
                                <th>Min. Booking Amount</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($coupons->num_rows > 0): ?>
                                <?php while ($coupon = $coupons->fetch_assoc()): ?>
                                    <tr>
                                        <td style="font-weight: 800; font-family: monospace; font-size:16px; color: #2563eb; letter-spacing: 0.5px;">
                                            <?= htmlspecialchars($coupon['code']) ?>
                                        </td>
                                        <td style="text-transform: capitalize; font-weight: 600;">
                                            <?= htmlspecialchars($coupon['type']) ?>
                                        </td>
                                        <td style="font-weight: 700; color: #0f172a;">
                                            <?= $coupon['type'] === 'percentage' ? number_format($coupon['value']) . '%' : 'BDT ' . number_format($coupon['value']) ?>
                                        </td>
                                        <td style="font-weight: 600;">
                                            BDT <?= number_format($coupon['min_amount']) ?>
                                        </td>
                                        <td>
                                            <?php if ($coupon['status'] == 1): ?>
                                                <span class="status-badge status-active"><i class="fa fa-circle"></i> Active</span>
                                            <?php else: ?>
                                                <span class="status-badge status-inactive"><i class="fa fa-circle"></i> Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="actions">
                                                <a href="?toggle_status=<?= $coupon['id'] ?>" class="btn-action btn-toggle" title="Toggle Active Status">
                                                    <i class="fa fa-sync"></i>
                                                </a>
                                                <a href="?delete=<?= $coupon['id'] ?>" class="btn-action btn-delete" onclick="return confirm('Delete this coupon?')" title="Delete Coupon">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: #94a3b8; padding: 40px;">No coupons found. Click "Add Coupon" to create one.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <!-- ADD COUPON MODAL -->
    <div id="addCouponModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Coupon</h3>
                <span class="close-btn" onclick="closeModal()">&times;</span>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Coupon Code</label>
                        <input type="text" name="code" placeholder="e.g. BONDHU10" style="text-transform: uppercase;" required>
                    </div>

                    <div class="form-group">
                        <label>Discount Type</label>
                        <select name="type" required>
                            <option value="percentage">Percentage (%)</option>
                            <option value="fixed">Fixed BDT Amount (Tk)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Discount Value</label>
                        <input type="number" step="0.01" name="value" placeholder="e.g. 10 for 10% or 500 for 500 BDT" required>
                    </div>

                    <div class="form-group">
                        <label>Minimum Booking Amount (BDT)</label>
                        <input type="number" step="0.01" name="min_amount" value="0.00">
                    </div>

                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" name="add_coupon" class="btn-submit">Add Coupon</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addCouponModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('addCouponModal').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('addCouponModal');
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }

        // Sidebar Toggle logic
        const toggleBtn = document.getElementById('toggle-btn');
        const sidebar = document.getElementById('sidebar');
        const main = document.querySelector('.main');
        if (toggleBtn) {
            toggleBtn.onclick = function() {
                sidebar.classList.toggle('close');
                main.classList.toggle('expand');
            }
        }
    </script>
</body>
</html>
