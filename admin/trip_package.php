<?php
session_start();
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}
include '../config/config.php';

$result = $mysqli->query("
    SELECT *
    FROM packages
    ORDER BY id DESC
");

/* STATS */
$totalPackages = $mysqli->query("
    SELECT COUNT(*) as total
    FROM packages
")->fetch_assoc()['total'];

$activePackages = $mysqli->query("
    SELECT COUNT(*) as total
    FROM packages
    WHERE status='active'
")->fetch_assoc()['total'];

$inactivePackages = $mysqli->query("
    SELECT COUNT(*) as total
    FROM packages
    WHERE status='inactive'
")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trip Packages - Bondhu Travel</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* TOP BAR */
        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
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

        /* BUTTONS */
        .add-btn {
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            color: #ffffff;
            padding: 12px 22px;
            border-radius: var(--radius-md);
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
            transition: all 0.25s ease;
        }

        .add-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.3);
            background: linear-gradient(135deg, var(--primary-hover), #172554);
        }

        /* STATS GRID */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }

        .stat-details h4 {
            margin: 0 0 6px 0;
            font-size: 12px;
            color: var(--slate-600);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-details h3 {
            margin: 0;
            font-size: 26px;
            color: var(--dark);
            font-weight: 800;
        }

        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        .stat-icon.blue { background: var(--primary-light); color: var(--primary); }
        .stat-icon.green { background: var(--success-light); color: var(--success); }
        .stat-icon.red { background: var(--danger-light); color: var(--danger); }

        /* TABLE CONTAINER CARD */
        .card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            margin-bottom: 35px;
            box-sizing: border-box;
        }

        .card-header-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--slate-100);
            flex-wrap: wrap;
            gap: 15px;
        }

        .card-header-flex h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            color: var(--dark);
        }

        /* SEARCH BOX */
        .search-box-container {
            display: flex;
            align-items: center;
            background: #ffffff;
            padding: 8px 14px;
            border-radius: 12px;
            border: 1px solid var(--slate-200);
            width: 260px;
            transition: all 0.25s ease;
            box-shadow: var(--shadow-sm);
        }

        .search-box-container i {
            color: #94a3b8;
            font-size: 13px;
        }

        .search-box-container input {
            border: none;
            outline: none;
            background: transparent;
            width: 100%;
            margin-left: 8px;
            font-family: inherit;
            font-size: 13px;
            color: var(--slate-800);
        }

        .search-box-container input::placeholder {
            color: #94a3b8;
        }

        .search-box-container:focus-within {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        /* TABLE VIEWPORT */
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

        table.modern-table tr:hover {
            background: var(--slate-50);
        }

        /* PACKAGE IMAGE & DETAILS */
        .package-meta-flex {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .package-img {
            width: 80px;
            height: 55px;
            border-radius: var(--radius-md);
            object-fit: cover;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--slate-200);
        }

        .package-info h4 {
            margin: 0 0 4px 0;
            font-size: 14px;
            font-weight: 700;
            color: var(--dark);
        }

        .package-info p {
            margin: 0;
            font-size: 11.5px;
            color: var(--slate-600);
            font-weight: 500;
        }

        /* BADGES */
        .badge-status {
            display: inline-flex;
            align-items: center;
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 11.5px;
            font-weight: 700;
        }

        .badge-status.active {
            background: var(--success-light);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.15);
        }

        .badge-status.inactive {
            background: var(--danger-light);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.15);
        }

        .badge-status.seat-badge {
            background: var(--primary-light);
            color: var(--primary);
            border: 1px solid rgba(37, 99, 235, 0.12);
            font-weight: 800;
        }

        .badge-status.price-badge {
            background: var(--success-light);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.12);
            font-weight: 800;
        }

        /* ACTIONS */
        .actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.2s ease;
            border: 1px solid transparent;
            font-size: 14px;
            cursor: pointer;
        }

        .action-btn.edit-btn {
            background: var(--primary-light);
            color: var(--primary);
            border-color: rgba(37, 99, 235, 0.1);
        }

        .action-btn.edit-btn:hover {
            background: var(--primary);
            color: #ffffff;
            transform: scale(1.05);
        }

        .action-btn.delete-btn {
            background: var(--danger-light);
            color: var(--danger);
            border-color: rgba(239, 68, 68, 0.1);
        }

        .action-btn.delete-btn:hover {
            background: var(--danger);
            color: #ffffff;
            transform: scale(1.05);
        }
    </style>
</head>
<body>

    <!-- SIDEBAR & HEADER -->
    <?php include 'sidebar.php'; ?>
    <?php include 'header.php'; ?>

    <div class="main">

        <!-- TOP BAR -->
        <div class="top-bar">
            <div class="title-box">
                <h2>Trip Packages</h2>
                <p>Manage all travel packages and package details</p>
            </div>

            <a href="add_package.php" class="add-btn">
                <i class="fa-solid fa-plus"></i> Add Package
            </a>
        </div>

        <!-- STATS GRID -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-details">
                    <h4>Total Packages</h4>
                    <h3><?= number_format($totalPackages) ?></h3>
                </div>
                <div class="stat-icon blue">
                    <i class="fa-solid fa-box"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-details">
                    <h4>Active</h4>
                    <h3><?= number_format($activePackages) ?></h3>
                </div>
                <div class="stat-icon green">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-details">
                    <h4>Inactive</h4>
                    <h3><?= number_format($inactivePackages) ?></h3>
                </div>
                <div class="stat-icon red">
                    <i class="fa-solid fa-circle-xmark"></i>
                </div>
            </div>
        </div>

        <!-- TABLE CARD -->
        <div class="card">
            
            <div class="card-header-flex">
                <h3>All Available Packages</h3>
                
                <div class="search-box-container">
                    <i class="fa-solid fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search packages...">
                </div>
            </div>

            <div class="table-responsive">
                <table class="modern-table" id="packageTable">
                    <thead>
                        <tr>
                            <th style="width: 60px;">SL</th>
                            <th>Package Info</th>
                            <th>Location</th>
                            <th>Price</th>
                            <th>Duration</th>
                            <th>Seats Availability</th>
                            <th>Status</th>
                            <th style="width: 120px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sl = 1;
                        if ($result && $result->num_rows > 0):
                            while($row = $result->fetch_assoc()):
                                // Fetch booked seats count for this package
                                $bookedQuery = $mysqli->query("SELECT SUM(persons) as total FROM bookings WHERE package_id = '{$row['id']}' AND status = 'Approved'");
                                $bookedData = $bookedQuery->fetch_assoc();
                                $bookedSeats = $bookedData['total'] ?? 0;
                                $total_seats = intval($row['total_seats']);
                                $availSeats = $total_seats - $bookedSeats;
                        ?>
                        <tr>
                            <td style="color: var(--slate-600); font-weight: 600;"><?= $sl++ ?></td>
                            <td>
                                <div class="package-meta-flex">
                                    <img src="../assets/images/packages/<?= htmlspecialchars($row['image']) ?>" 
                                         class="package-img" 
                                         onerror="this.src='../assets/images/default.jpg'">
                                    <div class="package-info">
                                        <h4><?= htmlspecialchars($row['title']) ?></h4>
                                        <p>Package ID: #<?= $row['id'] ?></p>
                                    </div>
                                </div>
                            </td>
                            <td style="font-weight: 500;">📍 <?= htmlspecialchars($row['location']) ?></td>
                            <td>
                                <span class="badge-status price-badge">
                                    ৳<?= number_format($row['price']) ?>
                                </span>
                            </td>
                            <td style="color: var(--slate-700); font-weight: 500;"><?= htmlspecialchars($row['duration']) ?></td>
                            <td>
                                <span class="badge-status seat-badge">
                                    Booked: <?= $bookedSeats ?> / <?= $total_seats ?> (<?= $availSeats ?> Left)
                                </span>
                            </td>
                            <td>
                                <span class="badge-status <?= strtolower($row['status']) ?>">
                                    <?= ucfirst($row['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="edit_package.php?id=<?= $row['id'] ?>" class="action-btn edit-btn" title="Edit Package">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <a href="delete_package.php?id=<?= $row['id'] ?>" 
                                       class="action-btn delete-btn" 
                                       title="Delete Package" 
                                       onclick="return confirm('Are you sure you want to delete this package?')">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: var(--slate-600); padding: 30px;">
                                No packages found
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </div>

    <script>
        /* LOCAL CLIENT-SIDE SEARCH */
        document.getElementById('searchInput')?.addEventListener('keyup', function() {
            const value = this.value.toLowerCase();
            const rows = document.querySelectorAll('#packageTable tbody tr');
            
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                if (row.cells.length > 1) {
                    row.style.display = text.includes(value) ? '' : 'none';
                }
            });
        });
    </script>

</body>
</html>