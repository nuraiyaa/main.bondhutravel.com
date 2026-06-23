<?php
session_start();

/* LOGIN CHECK */
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}

/* ROLE CHECK */
if(
    !isset($_SESSION['admin_role']) ||
    $_SESSION['admin_role'] != 'superadmin'
){
    header("Location: trips.php");
    exit();
}

include '../config/config.php';

$range = $_GET['range'] ?? 'today';

switch($range){

    case 'month':
        $dateFilter = "MONTH(tb.created_at)=MONTH(CURDATE())
                       AND YEAR(tb.created_at)=YEAR(CURDATE())";
        break;

    case 'year':
        $dateFilter = "YEAR(tb.created_at)=YEAR(CURDATE())";
        break;

    case 'all':
        $dateFilter = "1";
        break;

    default:
        $dateFilter = "DATE(tb.created_at)=CURDATE()";
}

/* TOTAL BOOKINGS */
$totalBookings = $mysqli->query("
    SELECT COUNT(*) as total
    FROM trip_bookings tb
    WHERE $dateFilter
")->fetch_assoc()['total'];

/* TOTAL TRIPS */
$totalTrips = $mysqli->query("
    SELECT COUNT(*) as total
    FROM trips
")->fetch_assoc()['total'];

/* PENDING BOOKINGS */
$pendingBookings = $mysqli->query("
    SELECT COUNT(*) as total
    FROM trip_bookings tb
    WHERE status='Pending'
    AND $dateFilter
")->fetch_assoc()['total'];

/* APPROVED BOOKINGS */
$approvedBookings = $mysqli->query("
    SELECT COUNT(*) as total
    FROM trip_bookings tb
    WHERE status='Approved'
    AND $dateFilter
")->fetch_assoc()['total'];

/* TOTAL EARNINGS */
$earnings = $mysqli->query("
    SELECT SUM(tb.persons * t.price) as total
    FROM trip_bookings tb
    JOIN trips t ON tb.trip_id = t.id
    WHERE tb.status='Approved'
    AND $dateFilter
")->fetch_assoc()['total'];

$earnings = $earnings ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Overview - Bondhu Travel</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* DASHBOARD CONTENT BASE styling */
        .dashboard-title-area {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .dashboard-title-area h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            color: var(--dark);
            letter-spacing: -0.5px;
        }

        /* Range selector tabs */
        .range-tabs {
            display: flex;
            background: #ffffff;
            padding: 6px;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
            gap: 4px;
            box-shadow: var(--shadow-sm);
        }

        .range-tab {
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            color: var(--slate-600);
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .range-tab:hover {
            color: var(--primary);
            background: var(--slate-50);
        }

        .range-tab.active {
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);
        }

        /* Stats grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 24px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .stat-icon.blue { background: var(--primary-light); color: var(--primary); }
        .stat-icon.cyan { background: var(--info-light); color: var(--info); }
        .stat-icon.warning { background: var(--warning-light); color: var(--warning); }
        .stat-icon.success { background: var(--success-light); color: var(--success); }
        .stat-icon.purple { background: rgba(139, 92, 246, 0.06); color: #8b5cf6; }

        .stat-details h4 {
            margin: 0 0 6px 0;
            font-size: 12.5px;
            color: var(--slate-600);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-details h3 {
            margin: 0;
            font-size: 24px;
            color: var(--dark);
            font-weight: 800;
        }

        /* Container Card */
        .card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            margin-bottom: 35px;
            box-sizing: border-box;
        }

        .card-title {
            margin: 0 0 24px 0;
            font-size: 17px;
            font-weight: 800;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid var(--slate-100);
            padding-bottom: 16px;
        }

        .card-title i {
            font-size: 18px;
        }

        /* Modern Table */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            border-radius: var(--radius-md);
            border: 1px solid var(--slate-200);
        }

        table.modern-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        table.modern-table th {
            background: var(--slate-50);
            padding: 16px 20px;
            font-size: 11px;
            font-weight: 800;
            color: var(--slate-600);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border-bottom: 1px solid var(--slate-200);
        }

        table.modern-table td {
            padding: 16px 20px;
            font-size: 14.5px;
            color: var(--slate-800);
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
        }

        table.modern-table tr:last-child td {
            border-bottom: none;
        }

        table.modern-table tr:hover {
            background: var(--slate-50);
        }

        /* Badges */
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-status.approved {
            background: var(--success-light);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.15);
        }

        .badge-status.pending {
            background: var(--warning-light);
            color: var(--warning);
            border: 1px solid rgba(245, 158, 11, 0.15);
        }
    </style>
</head>
<body>

    <!-- INCLUDE SIDEBAR & HEADER -->
    <?php include 'sidebar.php'; ?>
    <?php include 'header.php'; ?>

    <div class="main">

        <!-- TITLE AREA & TABS -->
        <div class="dashboard-title-area">
            <div>
                <h2>📊 Dashboard Overview</h2>
                <p style="margin: 5px 0 0 0; font-size: 14px; color: var(--slate-600); font-weight: 500;">
                    Business metrics and bookings for Bondhu Travel packages
                </p>
            </div>
            
            <div class="range-tabs">
                <a href="?range=today" class="range-tab <?= $range=='today'?'active':'' ?>">Today</a>
                <a href="?range=month" class="range-tab <?= $range=='month'?'active':'' ?>">This Month</a>
                <a href="?range=year" class="range-tab <?= $range=='year'?'active':'' ?>">This Year</a>
                <a href="?range=all" class="range-tab <?= $range=='all'?'active':'' ?>">All Time</a>
            </div>
        </div>

        <!-- STATS GRID -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-details">
                    <h4>Total Bookings</h4>
                    <h3><?= number_format($totalBookings) ?></h3>
                </div>
                <div class="stat-icon blue">
                    <i class="fas fa-ticket-alt"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-details">
                    <h4>Total Trips</h4>
                    <h3><?= number_format($totalTrips) ?></h3>
                </div>
                <div class="stat-icon cyan">
                    <i class="fas fa-route"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-details">
                    <h4>Pending Bookings</h4>
                    <h3><?= number_format($pendingBookings) ?></h3>
                </div>
                <div class="stat-icon warning">
                    <i class="fas fa-clock"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-details">
                    <h4>Approved Bookings</h4>
                    <h3><?= number_format($approvedBookings) ?></h3>
                </div>
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-details">
                    <h4>Earnings</h4>
                    <h3>৳<?= number_format($earnings) ?></h3>
                </div>
                <div class="stat-icon purple">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>
        </div>

        <!-- RECENT BOOKINGS CARD -->
        <div class="card">
            <div class="card-title">
                <i class="fas fa-history" style="color: var(--primary);"></i>
                Recent Trip Bookings
            </div>

            <div class="table-responsive">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Trip</th>
                            <th>Name</th>
                            <th>Persons</th>
                            <th>Mobile</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $recent = $mysqli->query("
                            SELECT tb.*, t.title, t.price
                            FROM trip_bookings tb
                            JOIN trips t ON tb.trip_id = t.id
                            ORDER BY tb.id DESC
                            LIMIT 20
                        ");

                        if ($recent && $recent->num_rows > 0):
                            while($row = $recent->fetch_assoc()):
                                $total = $row['persons'] * $row['price'];
                        ?>
                        <tr>
                            <td style="font-weight: 700; color: var(--dark);"><?= htmlspecialchars($row['title']) ?></td>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['persons']) ?></td>
                            <td><?= htmlspecialchars($row['mobile']) ?></td>
                            <td style="font-weight: 700; color: var(--primary);">৳<?= number_format($total) ?></td>
                            <td>
                                <?php if($row['status']=='Approved'): ?>
                                    <span class="badge-status approved">
                                        Approved
                                    </span>
                                <?php else: ?>
                                    <span class="badge-status pending">
                                        Pending
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td style="color: var(--slate-600); font-size: 13.5px;">
                                <?= date('d M Y', strtotime($row['created_at'])) ?>
                            </td>
                        </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--slate-600); padding: 30px;">
                                No recent bookings found
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>
</html>