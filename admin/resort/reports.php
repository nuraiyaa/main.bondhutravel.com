<?php
include 'config.php';

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| FILTERS
|--------------------------------------------------------------------------
*/

$status = $_GET['status'] ?? 'all';

$checkin  = $_GET['checkin'] ?? '';
$checkout = $_GET['checkout'] ?? '';

$whereConditions = [];

if($status != 'all'){
    $whereConditions[] = "status='$status'";
}

if(!empty($checkin)){
    $whereConditions[] = "checkin >= '$checkin'";
}

if(!empty($checkout)){
    $whereConditions[] = "checkout <= '$checkout'";
}

$where = '';

if(count($whereConditions) > 0){
    $where = "WHERE " . implode(" AND ", $whereConditions);
}

/*
|--------------------------------------------------------------------------
| TOTAL REPORTS
|--------------------------------------------------------------------------
*/

$totalBookings = $conn->query("SELECT COUNT(*) as total 
FROM resort_booking")->fetch_assoc()['total'];

$totalPending = $conn->query("SELECT COUNT(*) as total 
FROM resort_booking 
WHERE status='pending'")->fetch_assoc()['total'];

$totalConfirmed = $conn->query("SELECT COUNT(*) as total 
FROM resort_booking 
WHERE status='confirmed'")->fetch_assoc()['total'];

$totalCancelled = $conn->query("SELECT COUNT(*) as total 
FROM resort_booking 
WHERE status='cancelled'")->fetch_assoc()['total'];

/*
|--------------------------------------------------------------------------
| FETCH BOOKINGS
|--------------------------------------------------------------------------
*/

$query = "
SELECT *
FROM resort_booking
$where
ORDER BY id DESC
";

$result = $conn->query($query);

?>

<!DOCTYPE html>
<html>
<head>

<meta charset="UTF-8">
<title>Reports - Bondhu Travel</title>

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
    margin-bottom:25px;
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

/* STATS */

.stats-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
    gap:24px;
    margin-bottom:30px;
}

.stat-card{
    background:#fff;
    padding:24px;
    border-radius:20px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.02);
    border: 1px solid var(--slate-200);
    position:relative;
    overflow:hidden;
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.06);
}

.stat-card h3{
    color: var(--slate-600);
    margin: 0 0 10px 0;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-card h1{
    font-size:32px;
    font-weight: 800;
    color: var(--dark);
    margin: 0;
}

.stat-icon{
    position:absolute;
    right:20px;
    top:20px;
    width:48px;
    height:48px;
    border-radius:12px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:20px;
    color:#fff;
}

.blue{ background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); }
.green{ background: linear-gradient(135deg, #10b981 0%, #047857 100%); }
.yellow{ background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%); }
.red{ background: linear-gradient(135deg, #f43f5e 0%, #be123c 100%); }

/* FILTER */

.filter-card{
    background:#fff;
    padding:24px;
    border-radius:20px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.02);
    border: 1px solid var(--slate-200);
    margin-bottom:30px;
}

.filter-form{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
    gap:20px;
    align-items: flex-end;
}

.form-group{
    display: flex;
    flex-direction: column;
}

.form-group label{
    display:block;
    margin-bottom:8px;
    color: var(--slate-700);
    font-weight:700;
    font-size:13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.form-group input,
.form-group select{
    width:100%;
    height:48px;
    border:1px solid var(--slate-200);
    border-radius:12px;
    padding:0 16px;
    outline:none;
    font-size:14px;
    color: var(--slate-800);
    background: var(--slate-50);
    transition: all 0.2s ease;
}

.form-group input:focus,
.form-group select:focus {
    border-color: var(--primary);
    background: #fff;
}

.filter-btn{
    height:48px;
    width: 100%;
    border:none;
    background: var(--primary);
    color:#fff;
    border-radius:12px;
    font-weight:700;
    font-size: 14px;
    cursor:pointer;
    transition: all 0.2s ease;
    box-shadow: 0 4px 15px rgba(37, 99, 235, 0.2);
}

.filter-btn:hover {
    background: var(--primary-hover);
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(37, 99, 235, 0.3);
}

.pdf-btn{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:12px 20px;
    border-radius:12px;
    background: var(--danger);
    color:#fff;
    text-decoration:none;
    font-weight:700;
    font-size: 14px;
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.2);
    transition: all 0.2s ease;
}

.pdf-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(239, 68, 68, 0.35);
}

/* TABLE */

.table-card{
    background:#fff;
    border-radius:20px;
    overflow:hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.02);
    border: 1px solid var(--slate-200);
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
    padding:16px 20px;
    text-align:left;
    font-size:12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid var(--slate-200);
}

table tbody td{
    padding:16px 20px;
    border-bottom:1px solid var(--slate-100);
    color: var(--slate-700);
    font-size: 14px;
}

table tbody tr:hover{
    background: var(--slate-50);
}

.customer-name{
    font-weight:700;
    color: var(--dark);
    margin-bottom:3px;
}

.customer-phone{
    color: var(--slate-400);
    font-size:12px;
    font-weight: 600;
}

/* STATUS */

.status{
    padding:6px 12px;
    border-radius:50px;
    font-size:12px;
    font-weight:700;
    text-transform:capitalize;
    display: inline-block;
}

.pending{
    background:#fef3c7;
    color:#d97706;
}

.confirmed{
    background:#d1fae5;
    color:#059669;
}

.cancelled{
    background:#fee2e2;
    color:#dc2626;
}

.empty{
    padding:80px 20px;
    text-align:center;
}

.empty i{
    font-size:55px;
    color:#94a3b8;
    margin-bottom:15px;
}

.empty h2{
    margin-bottom:10px;
    color:#334155;
}

.empty p{
    color:#64748b;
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
            <h1>Booking Reports</h1>
            <p>Track all booking reports & analytics</p>
        </div>

        <a href="download-report.php?status=<?php echo $status; ?>&checkin=<?php echo $checkin; ?>&checkout=<?php echo $checkout; ?>" class="pdf-btn">

            <i class="fa-solid fa-file-pdf"></i>
            Download PDF

        </a>

    </div>

    <!-- STATS -->

    <div class="stats-grid">

        <div class="stat-card">

            <div class="stat-icon blue">
                <i class="fa-solid fa-calendar-check"></i>
            </div>

            <h3>Total Bookings</h3>
            <h1><?php echo $totalBookings; ?></h1>

        </div>

        <div class="stat-card">

            <div class="stat-icon yellow">
                <i class="fa-solid fa-clock"></i>
            </div>

            <h3>Pending</h3>
            <h1><?php echo $totalPending; ?></h1>

        </div>

        <div class="stat-card">

            <div class="stat-icon green">
                <i class="fa-solid fa-circle-check"></i>
            </div>

            <h3>Approved</h3>
            <h1><?php echo $totalConfirmed; ?></h1>

        </div>

        <div class="stat-card">

            <div class="stat-icon red">
                <i class="fa-solid fa-circle-xmark"></i>
            </div>

            <h3>Rejected</h3>
            <h1><?php echo $totalCancelled; ?></h1>

        </div>

    </div>

    <!-- FILTER -->

    <div class="filter-card">

        <form method="GET" class="filter-form">

            <div class="form-group">

                <label>Status</label>

                <select name="status">

                    <option value="all"
                    <?php if($status=='all') echo 'selected'; ?>>
                        All
                    </option>

                    <option value="pending"
                    <?php if($status=='pending') echo 'selected'; ?>>
                        Pending
                    </option>

                    <option value="confirmed"
                    <?php if($status=='confirmed') echo 'selected'; ?>>
                        Approved
                    </option>

                    <option value="cancelled"
                    <?php if($status=='cancelled') echo 'selected'; ?>>
                        Rejected
                    </option>

                </select>

            </div>

            <div class="form-group">

                <label>Check In Date</label>

                <input type="date"
                name="checkin"
                value="<?php echo $checkin; ?>">

            </div>

            <div class="form-group">

                <label>Check Out Date</label>

                <input type="date"
                name="checkout"
                value="<?php echo $checkout; ?>">

            </div>

            <div>

                <button class="filter-btn">
                    Filter Reports
                </button>

            </div>

        </form>

    </div>

    <!-- TABLE -->

    <div class="table-card">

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

                <?php if($result->num_rows > 0){ ?>

                    <?php while($row = $result->fetch_assoc()){ ?>

                    <tr>

                        <td>#<?php echo $row['id']; ?></td>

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

                                <i class="fa-solid fa-chart-column"></i>

                                <h2>No Reports Found</h2>

                                <p>No booking reports available.</p>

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