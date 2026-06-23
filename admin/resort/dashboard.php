<?php
include 'config.php';

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| FILTER
|--------------------------------------------------------------------------
*/

$filter = $_GET['filter'] ?? 'all';

$where = "";

if($filter == 'today'){

    $where = "WHERE DATE(created_at)=CURDATE()";

}elseif($filter == 'month'){

    $where = "WHERE MONTH(created_at)=MONTH(CURDATE())
              AND YEAR(created_at)=YEAR(CURDATE())";

}elseif($filter == 'year'){

    $where = "WHERE YEAR(created_at)=YEAR(CURDATE())";
}

/*
|--------------------------------------------------------------------------
| STATISTICS
|--------------------------------------------------------------------------
*/

$totalBookings = $conn->query("
SELECT COUNT(*) as total
FROM resort_booking
$where
")->fetch_assoc()['total'];

$pendingBookings = $conn->query("
SELECT COUNT(*) as total
FROM resort_booking
" . ($where ? $where . " AND" : "WHERE") . "
status='pending'
")->fetch_assoc()['total'];

$rejectedBookings = $conn->query("
SELECT COUNT(*) as total
FROM resort_booking
" . ($where ? $where . " AND" : "WHERE") . "
status='cancelled'
")->fetch_assoc()['total'];

$totalCustomers = $conn->query("
SELECT COUNT(DISTINCT phone) as total
FROM resort_booking
$where
")->fetch_assoc()['total'];

$totalEarnings = $conn->query("
SELECT SUM(total) as total
FROM resort_booking
" . ($where ? $where . " AND" : "WHERE") . "
status='confirmed'
")->fetch_assoc()['total'];

$totalEarnings = $totalEarnings ?? 0;

/*
|--------------------------------------------------------------------------
| RECENT BOOKINGS
|--------------------------------------------------------------------------
*/

$recentQuery = "
SELECT *
FROM resort_booking
$where
ORDER BY id DESC
LIMIT 20
";

$recentResult = $conn->query($recentQuery);

?>

<!DOCTYPE html>
<html>
<head>

<meta charset="UTF-8">
<title>Dashboard - Bondhu Travel</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<link rel="stylesheet" href="admin.css">

<style>

.page{
    padding:30px;
}

/* TOP */

.page-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:20px;
    flex-wrap:wrap;
    margin-bottom:30px;
}

.page-title h1{
    font-size: 32px;
    font-weight: 800;
    color: var(--dark);
    margin: 0 0 6px 0;
    letter-spacing: -0.5px;
}

.page-title p{
    color: var(--slate-600);
    font-size: 14px;
    margin: 0;
}

/* FILTERS */

.filters{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
}

.filter-btn{
    padding: 10px 18px;
    border-radius: 10px;
    text-decoration: none;
    background: #fff;
    color: var(--slate-600);
    font-weight: 600;
    font-size: 14px;
    border: 1px solid var(--slate-200);
    transition: all 0.2s ease;
}

.filter-btn:hover{
    background: var(--slate-50);
    color: var(--dark);
}

.filter-btn.active{
    background: var(--primary);
    color: #fff;
    border-color: var(--primary);
    box-shadow: 0 4px 12px rgba(37,99,235,0.2);
}

/* CARDS */

.cards{
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 24px;
    margin-bottom: 35px;
}

.card{
    background: #fff;
    border-radius: 20px;
    padding: 24px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.02);
    border: 1px solid var(--slate-200);
    transition: all 0.3s ease;
}

.card:hover{
    transform: translateY(-4px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.06);
}

.card::before{
    content:'';
    position:absolute;
    top:-50px;
    right:-50px;
    width:130px;
    height:130px;
    border-radius:50%;
    background:rgba(255,255,255,0.08);
}

.card-top{
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.card-top h3{
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: rgba(255,255,255,0.85);
}

.card-icon{
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    background: rgba(255,255,255,0.18);
    color: #fff;
}

.card h1{
    font-size: 36px;
    font-weight: 800;
    color: #fff;
    margin: 0;
}

.blue-gradient{
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
}

.green-gradient{
    background: linear-gradient(135deg, #10b981 0%, #047857 100%);
}

.red-gradient{
    background: linear-gradient(135deg, #f43f5e 0%, #be123c 100%);
}

.orange-gradient{
    background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%);
}

.purple-gradient{
    background: linear-gradient(135deg, #8b5cf6 0%, #5b21b6 100%);
}

/* TABLE */

.table-card{
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.02);
    border: 1px solid var(--slate-200);
}

.table-header{
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 24px;
    border-bottom: 1px solid var(--slate-200);
}

.table-header h2{
    font-size: 18px;
    font-weight: 800;
    color: var(--dark);
    margin: 0;
}

.see-all{
    text-decoration: none;
    color: var(--primary);
    font-weight: 700;
    font-size: 14px;
    transition: all 0.2s ease;
}

.see-all:hover{
    color: var(--primary-hover);
}

.table-responsive{
    overflow-x:auto;
}

table{
    width:100%;
    border-collapse:collapse;
}

table thead{
    background: var(--slate-50);
}

table thead th{
    color: var(--slate-600);
    padding: 16px 20px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid var(--slate-200);
}

table tbody td{
    padding: 16px 20px;
    border-bottom: 1px solid var(--slate-100);
    color: var(--slate-700);
    font-size: 14px;
}

table tbody tr:hover{
    background: var(--slate-50);
}

/* CUSTOMER */

.customer-name{
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 3px;
}

.customer-phone{
    color: var(--slate-400);
    font-size: 12px;
    font-weight: 600;
}

/* STATUS */

.status{
    padding: 6px 12px;
    border-radius: 50px;
    font-size: 12px;
    font-weight: 700;
    text-transform: capitalize;
    display: inline-block;
}

.pending{
    background: #fef3c7;
    color: #d97706;
}

.confirmed{
    background: #d1fae5;
    color: #059669;
}

.cancelled{
    background: #fee2e2;
    color: #dc2626;
}

/* EMPTY */

.empty{
    text-align:center;
    padding:80px 20px;
}

.empty i{
    font-size:60px;
    color:#94a3b8;
    margin-bottom:15px;
}

.empty h2{
    color:#334155;
    margin-bottom:10px;
}

.empty p{
    color:#64748b;
}

/* MOBILE */

@media(max-width:768px){

    .page{
        padding:15px;
    }

    .page-title h1{
        font-size:28px;
    }

    .cards{
        grid-template-columns:1fr;
    }

}

</style>

</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'header.php'; ?>

<div class="main">

<div class="page">

    <!-- TOP -->

    <div class="page-top">

        <div class="page-title">

            <h1>Dashboard</h1>

            <p>
                Welcome to Bondhu Travel Resort Admin Dashboard
            </p>

        </div>

        <!-- FILTERS -->

        <div class="filters">

            <a href="?filter=all"
            class="filter-btn <?php if($filter=='all') echo 'active'; ?>">
                All Time
            </a>

            <a href="?filter=today"
            class="filter-btn <?php if($filter=='today') echo 'active'; ?>">
                Today
            </a>

            <a href="?filter=month"
            class="filter-btn <?php if($filter=='month') echo 'active'; ?>">
                This Month
            </a>

            <a href="?filter=year"
            class="filter-btn <?php if($filter=='year') echo 'active'; ?>">
                This Year
            </a>

        </div>

    </div>

    <!-- CARDS -->

    <div class="cards">

        <div class="card blue-gradient">

            <div class="card-top">

                <h3>Total Bookings</h3>

                <div class="card-icon">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>

            </div>

            <h1><?php echo $totalBookings; ?></h1>

        </div>

        <div class="card orange-gradient">

            <div class="card-top">

                <h3>Pending Bookings</h3>

                <div class="card-icon">
                    <i class="fa-solid fa-clock"></i>
                </div>

            </div>

            <h1><?php echo $pendingBookings; ?></h1>

        </div>

        <div class="card red-gradient">

            <div class="card-top">

                <h3>Rejected Bookings</h3>

                <div class="card-icon">
                    <i class="fa-solid fa-circle-xmark"></i>
                </div>

            </div>

            <h1><?php echo $rejectedBookings; ?></h1>

        </div>

        <div class="card purple-gradient">

            <div class="card-top">

                <h3>Total Customers</h3>

                <div class="card-icon">
                    <i class="fa-solid fa-users"></i>
                </div>

            </div>

            <h1><?php echo $totalCustomers; ?></h1>

        </div>

        <div class="card green-gradient">

            <div class="card-top">

                <h3>Total Earnings</h3>

                <div class="card-icon">
                    <i class="fa-solid fa-dollar-sign"></i>
                </div>

            </div>

            <h1>৳<?php echo number_format($totalEarnings); ?></h1>

        </div>

    </div>

    <!-- RECENT BOOKINGS -->

    <div class="table-card">

        <div class="table-header">

            <h2>Recent Bookings</h2>

            <a href="bookings.php" class="see-all">
                See All
            </a>

        </div>

        <div class="table-responsive">

            <table>

                <thead>

                    <tr>
                        <th>#ID</th>
                        <th>Customer</th>
                        <th>Guests</th>
                        <th>Checkin</th>
                        <th>Checkout</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Booked At</th>
                    </tr>

                </thead>

                <tbody>

                <?php if($recentResult->num_rows > 0){ ?>

                    <?php while($row = $recentResult->fetch_assoc()){ ?>

                    <tr>

                        <td>
                            #<?php echo $row['id']; ?>
                        </td>

                        <td>

                            <div class="customer-name">
                                <?php echo $row['name']; ?>
                            </div>

                            <div class="customer-phone">
                                <?php echo $row['phone']; ?>
                            </div>

                        </td>

                        <td>
                            <?php echo $row['guests']; ?>
                        </td>

                        <td>
                            <?php echo $row['checkin']; ?>
                        </td>

                        <td>
                            <?php echo $row['checkout']; ?>
                        </td>

                        <td>
                            ৳<?php echo number_format($row['total']); ?>
                        </td>

                        <td>

                            <span class="status <?php echo $row['status']; ?>">
                                <?php echo $row['status']; ?>
                            </span>

                        </td>

                        <td>
                            <?php echo date("d M Y", strtotime($row['created_at'])); ?>
                        </td>

                    </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>

                        <td colspan="8">

                            <div class="empty">

                                <i class="fa-solid fa-calendar-xmark"></i>

                                <h2>No Recent Bookings</h2>

                                <p>
                                    No booking data available.
                                </p>

                            </div>

                        </td>

                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</div>

<script>

const toggleBtn = document.getElementById('toggle-btn');
const sidebar = document.getElementById('sidebar');
const topbar = document.querySelector('.topbar');
const main = document.querySelector('.main');

toggleBtn.onclick = function(){

    sidebar.classList.toggle('close');
    topbar.classList.toggle('expand');
    main.classList.toggle('expand');

}

</script>

</body>
</html>