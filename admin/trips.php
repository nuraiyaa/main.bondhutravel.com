<?php
session_start();
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}
include '../config/config.php';

/* PAGINATION */
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

if($page < 1){
    $page = 1;
}

$offset = ($page - 1) * $limit;

/* TOTAL */
$totalResult = $mysqli->query("SELECT COUNT(*) as total FROM trips");
$totalRows = $totalResult->fetch_assoc()['total'];

$totalPages = ceil($totalRows / $limit);

/* FETCH */
$result = $mysqli->query("
    SELECT * 
    FROM trips 
    ORDER BY id DESC 
    LIMIT $limit OFFSET $offset
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Trips - Bondhu Travel</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

        .add-btn:active {
            transform: scale(0.99);
        }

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

        /* CARD HEADER */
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

        @media (max-width: 576px) {
            .search-box-container {
                width: 100%;
            }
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

        table.modern-table tr:last-child td {
            border-bottom: none;
        }

        table.modern-table tr:hover {
            background: var(--slate-50);
        }

        /* TRIP IMAGE */
        .trip-img {
            width: 80px;
            height: 55px;
            border-radius: var(--radius-md);
            object-fit: cover;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--slate-200);
        }

        /* TITLE */
        .trip-title {
            font-weight: 700;
            color: var(--dark);
            font-size: 14.5px;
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

        .badge-status.seat-badge {
            background: var(--primary-light);
            color: var(--primary);
            border: 1px solid rgba(37, 99, 235, 0.12);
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

        /* PAGINATION */
        .pagination-container {
            padding-top: 24px;
            display: flex;
            justify-content: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .pagination-container a {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--slate-50);
            color: var(--slate-700);
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 13.5px;
            transition: all 0.2s ease;
            border: 1px solid var(--slate-200);
        }

        .pagination-container a:hover {
            background: var(--primary-light);
            color: var(--primary);
            border-color: rgba(37, 99, 235, 0.2);
        }

        .pagination-container a.active {
            background: var(--primary);
            color: #ffffff;
            border-color: var(--primary);
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);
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
                <h2>Manage Trips</h2>
                <p>Add, edit, or remove travel trip packages</p>
            </div>

            <a href="add_trip.php" class="add-btn">
                <i class="fa-solid fa-plus"></i>
                Add Trip
            </a>
        </div>

        <!-- TABLE CARD -->
        <div class="card">
            
            <!-- CARD HEADER -->
            <div class="card-header-flex">
                <h3>All Available Trips</h3>
                
                <div class="search-box-container">
                    <i class="fa fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search trips...">
                </div>
            </div>

            <!-- TABLE VIEWPORT -->
            <div class="table-responsive">
                <table class="modern-table" id="tripTable">
                    <thead>
                        <tr>
                            <th style="width: 60px;">SL</th>
                            <th style="width: 100px;">Image</th>
                            <th>Trip Title</th>
                            <th>Trip Date</th>
                            <th>Seats</th>
                            <th>Price</th>
                            <th style="width: 120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sl = $offset + 1;
                        if ($result && $result->num_rows > 0):
                            while($row = $result->fetch_assoc()):
                        ?>
                        <tr>
                            <td style="color: var(--slate-600); font-weight: 600;"><?= $sl++ ?></td>
                            <td>
                                <img src="../assets/images/trip/<?= htmlspecialchars($row['image']) ?>" 
                                     class="trip-img" 
                                     onerror="this.src='../assets/images/default.jpg'">
                            </td>
                            <td>
                                <div class="trip-title"><?= htmlspecialchars($row['title']) ?></div>
                            </td>
                            <td style="color: var(--slate-700); font-weight: 500;">
                                <?= date("d M Y", strtotime($row['trip_date'])) ?>
                            </td>
                            <td>
                                <span class="badge-status seat-badge">
                                    <?= htmlspecialchars($row['total_seats']) ?> Seats
                                </span>
                            </td>
                            <td>
                                <span class="badge-status price-badge" title="Standard Price per person">
                                    ৳<?= number_format($row['price']) ?> <small style="font-weight: 500; font-size: 10px;">/person</small>
                                </span>
                                <?php if(!empty($row['couple_price']) && $row['couple_price'] > 0): ?>
                                    <div style="margin-top: 4px;">
                                        <span class="badge-status" style="background: #fef2f2; color: #ef4444; border: 1px solid #fca5a5; font-weight: 800;" title="Couple Package Price">
                                            <i class="fas fa-heart" style="font-size: 10px;"></i> ৳<?= number_format($row['couple_price']) ?> <small style="font-weight: 500; font-size: 10px;">/couple</small>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="edit_trip.php?id=<?= $row['id'] ?>" 
                                       class="action-btn edit-btn" 
                                       title="Edit Trip">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <a href="delete_trip.php?id=<?= $row['id'] ?>" 
                                       class="action-btn delete-btn" 
                                       title="Delete Trip" 
                                       onclick="return confirm('Are you sure you want to delete this trip?')">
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
                            <td colspan="7" style="text-align: center; color: var(--slate-600); padding: 30px;">
                                No trips found
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION -->
            <?php if($totalPages > 1): ?>
            <div class="pagination-container">
                <?php for($i=1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?= $i ?>" class="<?= $page==$i ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>

        </div>

    </div>

    <script>
        /* LOCAL CLIENT-SIDE FILTER */
        document.getElementById('searchInput')?.addEventListener('keyup', function() {
            const value = this.value.toLowerCase();
            const rows = document.querySelectorAll('#tripTable tbody tr');
            
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                // Check if row has empty message, don't filter that
                if (row.cells.length > 1) {
                    row.style.display = text.includes(value) ? '' : 'none';
                }
            });
        });
    </script>

</body>
</html>