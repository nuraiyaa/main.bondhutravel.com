<?php 
include "config.php";
if(!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$search = $_GET['search'] ?? '';
$type = $_GET['type'] ?? '';

$where = "WHERE 1";

if($search){
    $search = $conn->real_escape_string($search);
    $where .= " AND (name LIKE '%$search%' OR phone LIKE '%$search%')";
}

$query = "
SELECT name, phone, COUNT(*) as total_booking, SUM(total) as total_spent
FROM boat_bookings
$where
GROUP BY phone
";

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Management - Admin Panel</title>
    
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
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
            --radius-sm: 6px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;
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

        /* Title Area */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-title-box h2 {
            margin: 0;
            font-size: 26px;
            font-weight: 800;
            color: var(--dark);
        }

        .page-title-box p {
            margin: 5px 0 0 0;
            font-size: 14px;
            color: var(--slate-600);
        }

        /* Filter Panel Card */
        .card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 24px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--slate-200);
            margin-bottom: 24px;
            box-sizing: border-box;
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

        /* Filters Layout */
        .filters-grid {
            display: grid;
            grid-template-columns: 2fr 1.2fr auto;
            gap: 16px;
            align-items: end;
        }

        @media(max-width: 576px) {
            .filters-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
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

        /* Buttons styling */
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
            text-decoration: none;
        }

        .btn-primary {
            background: var(--primary);
            color: #ffffff;
        }

        .btn-primary:hover {
            background: var(--primary-hover);
        }

        .btn-secondary {
            background: var(--slate-100);
            color: var(--slate-700);
            border: 1px solid var(--slate-200);
        }

        .btn-secondary:hover {
            background: var(--slate-200);
        }

        .btn-success {
            background: var(--success);
            color: #ffffff;
        }

        .btn-success:hover {
            background: #059669;
        }

        /* Checkbox styling */
        input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: var(--primary);
            cursor: pointer;
        }

        /* Table Card Layout */
        .table-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--slate-200);
            overflow: hidden;
            margin-bottom: 24px;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table.modern-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        table.modern-table th {
            background: var(--slate-50);
            padding: 16px 14px;
            font-size: 12px;
            font-weight: 700;
            color: var(--slate-700);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--slate-200);
        }

        table.modern-table td {
            padding: 14px;
            font-size: 14px;
            color: var(--slate-800);
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
        }

        table.modern-table tr:hover {
            background: var(--slate-50);
        }

        /* Customer Cell Meta */
        .customer-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .customer-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-weight: 800;
            font-size: 15px;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);
        }

        .customer-profile a {
            text-decoration: none;
            color: var(--dark);
            font-weight: 700;
            transition: color 0.15s;
        }

        .customer-profile a:hover {
            color: var(--primary);
        }

        /* Badges */
        .badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .badge-pill.regular {
            background: rgba(71, 85, 105, 0.08);
            color: var(--slate-700);
            border: 1px solid rgba(71, 85, 105, 0.15);
        }

        .badge-pill.vip {
            background: linear-gradient(135deg, #10b981, #059669);
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.2);
            border: none;
        }

        .badge-spent {
            background: rgba(16, 185, 129, 0.08);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.15);
        }

        .badge-count {
            background: rgba(37, 99, 235, 0.08);
            color: var(--primary);
            border: 1px solid rgba(37, 99, 235, 0.15);
        }

        /* Promotions Card */
        .sms-box {
            display: flex;
            flex-direction: column;
            gap: 12px;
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
            <div class="page-title-box">
                <h2>👥 Customer Management</h2>
                <p>Monitor client profiles, total bookings, spent amounts, and compile bulk promotional campaigns</p>
            </div>
        </div>

        <!-- Filter Card Panel -->
        <div class="card">
            <div class="card-title">
                <i class="fas fa-filter text-primary"></i> Filter Customers
            </div>
            <form method="GET">
                <div class="filters-grid">
                    <div class="form-group">
                        <label>Search Name / Phone</label>
                        <input type="text" name="search" class="form-control" placeholder="Search customer records..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="form-group">
                        <label>Customer Tier</label>
                        <select name="type" class="form-control">
                            <option value="">All Tiers</option>
                            <option value="vip" <?php echo ($type == 'vip') ? 'selected' : ''; ?>>VIP Guests (3+ Bookings)</option>
                            <option value="regular" <?php echo ($type == 'regular') ? 'selected' : ''; ?>>Regular Guests</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Customers Grid Card -->
        <div class="table-card">
            <div class="table-responsive">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAll"></th>
                            <th style="width: 60px;">#</th>
                            <th>Customer Name</th>
                            <th>Phone Number</th>
                            <th>Total Bookings</th>
                            <th>Total spent</th>
                            <th>Tier Level</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $i = 1;
                        if ($result && $result->num_rows > 0) {
                            while($row = $result->fetch_assoc()){ 
                                // Category Filters
                                if($type == 'vip' && $row['total_booking'] < 3) continue;
                                if($type == 'regular' && $row['total_booking'] >= 3) continue;
                        ?>
                            <tr>
                                <td style="text-align: center;">
                                    <input type="checkbox" class="userCheck" value="<?php echo htmlspecialchars($row['phone']); ?>">
                                </td>
                                <td><strong style="color: var(--slate-600);">#<?php echo $i++; ?></strong></td>
                                <td>
                                    <div class="customer-profile">
                                        <div class="customer-avatar">
                                            <?php echo strtoupper(substr($row['name'], 0, 1)); ?>
                                        </div>
                                        <a href="customer_details.php?phone=<?php echo urlencode($row['phone']); ?>">
                                            <?php echo htmlspecialchars($row['name']); ?>
                                        </a>
                                    </div>
                                </td>
                                <td><i class="fas fa-phone-alt" style="color:var(--slate-600); font-size:11px; margin-right:5px;"></i> <?php echo htmlspecialchars($row['phone']); ?></td>
                                <td>
                                    <span class="badge-pill badge-count">
                                        <?php echo $row['total_booking']; ?> bookings
                                    </span>
                                </td>
                                <td>
                                    <span class="badge-pill badge-spent">
                                        ৳<?php echo number_format($row['total_spent']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($row['total_booking'] >= 3){ ?>
                                        <span class="badge-pill vip"><i class="fas fa-star"></i> VIP</span>
                                    <?php } else { ?>
                                        <span class="badge-pill regular">Regular</span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='7' style='text-align:center; padding:30px; color:var(--slate-600);'>No customers found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Bulk SMS Promotion Card -->
        <div class="card">
            <div class="card-title">
                <i class="fas fa-paper-plane text-success"></i> Broadcast SMS Campaign
            </div>
            <div class="sms-box">
                <p style="font-size: 13px; color: var(--slate-600); margin: 0 0 10px 0;">
                    Select the check-boxes of customers in the list above, type your message below, and click Send.
                </p>
                <textarea id="smsText" class="form-control" rows="3" placeholder="Enter promotional or update message text..." style="resize: vertical;"></textarea>
                <div style="display: flex; justify-content: flex-end; margin-top: 8px;">
                    <button type="button" onclick="sendSMS()" class="btn btn-success">
                        <i class="fas fa-envelope"></i> Dispatch SMS Campaign
                    </button>
                </div>
            </div>
        </div>

    </div>

    <!-- Scripts -->
    <script>
        // Checkbox selection logic
        document.getElementById("selectAll").onclick = function(){
            document.querySelectorAll(".userCheck").forEach(c => c.checked = this.checked);
        }

        // SMS Dispatcher using Fetch AJAX
        function sendSMS(){
            let phones = [];
            document.querySelectorAll(".userCheck:checked").forEach(c => {
                phones.push(c.value);
            });

            if(phones.length === 0) {
                alert("Please select at least one customer to send the SMS to.");
                return;
            }

            let msg = document.getElementById("smsText").value.trim();
            if(msg === "") {
                alert("Please enter the message content.");
                return;
            }

            fetch("send_sms.php", {
                method: "POST",
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ phones: phones, message: msg })
            })
            .then(res => res.text())
            .then(data => {
                alert("API Response: " + data);
                // Clear text area and checkboxes on success
                document.getElementById("smsText").value = "";
                document.getElementById("selectAll").checked = false;
                document.querySelectorAll(".userCheck").forEach(c => c.checked = false);
            })
            .catch(err => {
                alert("Failed to send campaign: " + err);
            });
        }
    </script>
</body>
</html>