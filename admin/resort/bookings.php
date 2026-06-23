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

$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$page   = isset($_GET['page']) ? (int)$_GET['page'] : 1;

$limit = 20;
$offset = ($page - 1) * $limit;

$whereConditions = [];

if($filter == 'today'){
    $whereConditions[] = "DATE(created_at)=CURDATE()";
}
elseif($filter == 'month'){
    $whereConditions[] = "MONTH(created_at)=MONTH(CURDATE()) 
                          AND YEAR(created_at)=YEAR(CURDATE())";
}

if(!empty($search)){

    $search = $conn->real_escape_string($search);

    $whereConditions[] = "
        (name LIKE '%$search%' 
        OR phone LIKE '%$search%')
    ";
}

$where = '';

if(count($whereConditions) > 0){
    $where = "WHERE " . implode(" AND ", $whereConditions);
}

/*
|--------------------------------------------------------------------------
| UPDATE STATUS
|--------------------------------------------------------------------------
*/

if(isset($_GET['approve'])){

    $id = (int)$_GET['approve'];
    $admin_email = $_SESSION['admin_email'] ?? 'Admin';

    $conn->query("UPDATE resort_booking 
                  SET status='confirmed', confirmed_by='$admin_email' 
                  WHERE id='$id'");

    header("Location: bookings.php");
    exit();
}

if(isset($_GET['reject'])){

    $id = (int)$_GET['reject'];

    $conn->query("UPDATE resort_booking 
                  SET status='cancelled' 
                  WHERE id='$id'");

    header("Location: bookings.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| TOTAL ROWS
|--------------------------------------------------------------------------
*/

$countQuery = $conn->query("SELECT COUNT(*) as total 
                            FROM resort_booking 
                            $where");

$countData = $countQuery->fetch_assoc();

$totalRows = $countData['total'];

$totalPages = ceil($totalRows / $limit);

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
LIMIT $limit OFFSET $offset
";

$result = $conn->query($query);

?>

<!DOCTYPE html>
<html>
<head>

<meta charset="UTF-8">
<title>Bookings - Bondhu Travel</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="admin.css">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family: 'Plus Jakarta Sans', sans-serif;
}

body{
    background:#f8fafc;
    color: var(--slate-800);
}

/* PAGE */

.page {
    padding: 30px;
}

/* TOPBAR */
.page-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 20px;
}

.page-title h1 {
    font-size: 32px;
    font-weight: 800;
    color: var(--dark);
    margin: 0 0 6px 0;
    letter-spacing: -0.5px;
}

.page-title p {
    color: var(--slate-600);
    font-size: 14px;
    margin: 0;
}

/* SEARCH */
.search-form {
    display: flex;
    align-items: center;
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid var(--slate-200);
    min-width: 320px;
    height: 48px;
    transition: all 0.2s ease;
}

.search-form:focus-within {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
}

.search-form input {
    flex: 1;
    border: none;
    outline: none;
    padding: 0 16px;
    font-size: 14px;
    background: none;
    color: var(--slate-800);
}

.search-form button {
    width: 48px;
    height: 48px;
    border: none;
    background: var(--primary);
    color: #fff;
    cursor: pointer;
    font-size: 15px;
    transition: all 0.2s ease;
}

.search-form button:hover {
    background: var(--primary-hover);
}

/* FILTERS */
.filters {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.filter-btn {
    padding: 10px 18px;
    border-radius: 10px;
    text-decoration: none !important;
    font-weight: 600;
    font-size: 14px;
    border: 1px solid var(--slate-200);
    background: #fff !important;
    color: var(--slate-600) !important;
    transition: all 0.2s ease;
}

.filter-btn:hover {
    background: var(--slate-50) !important;
    color: var(--primary) !important;
}

.filter-btn.active {
    background: var(--primary) !important;
    color: #fff !important;
    border-color: var(--primary) !important;
    box-shadow: 0 4px 12px rgba(37,99,235,0.2);
}

.filter-btn.active:hover {
    color: #fff !important;
}

/* TABLE CARD */
.table-card {
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.02);
    border: 1px solid var(--slate-200);
}

.table-responsive {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

table thead {
    background: var(--slate-50);
}

table thead th {
    color: var(--slate-600);
    padding: 16px 20px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid var(--slate-200);
    white-space: nowrap;
}

table tbody tr {
    border-bottom: 1px solid var(--slate-100);
    transition: all 0.2s ease;
}

table tbody tr:hover {
    background: var(--slate-50);
}

table tbody td {
    padding: 16px 20px;
    color: var(--slate-700);
    vertical-align: middle;
    font-size: 14px;
}

/* CUSTOMER */
.customer-name {
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 3px;
}

.customer-phone {
    color: var(--slate-400);
    font-size: 12px;
    font-weight: 600;
}

/* ROOM */
.room-box {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 220px;
}

.room-item {
    background: var(--slate-50);
    border: 1px solid var(--slate-200);
    border-left: 4px solid var(--primary);
    border-radius: 10px;
    padding: 8px 12px;
    transition: all 0.2s ease;
}

.room-item:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.04);
}

.room-name {
    font-size: 13px;
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 4px;
}

.room-price {
    font-size: 13px;
    font-weight: 700;
    color: var(--primary);
}

/* STATUS */
.status {
    padding: 6px 12px;
    border-radius: 50px;
    font-size: 12px;
    font-weight: 700;
    text-transform: capitalize;
    display: inline-block;
}

.pending {
    background: #fef3c7;
    color: #d97706;
}

.confirmed {
    background: #d1fae5;
    color: #059669;
}

.cancelled {
    background: #fee2e2;
    color: #dc2626;
}

.refunded {
    background: #f3e8ff;
    color: #7e22ce;
}

/* ACTIONS */
.actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.btn {
    padding: 8px 14px;
    border-radius: 8px;
    text-decoration: none !important;
    color: #fff !important;
    font-size: 12px;
    font-weight: 700;
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-approve {
    background: var(--success) !important;
    color: #fff !important;
}

.btn-approve:hover {
    background: #059669 !important;
}

.btn-reject {
    background: var(--danger) !important;
    color: #fff !important;
}

.btn-reject:hover {
    background: #dc2626 !important;
}

.btn-refund {
    background: #8b5cf6 !important;
    color: #fff !important;
}

.btn-refund:hover {
    background: #7c3aed !important;
}

.btn-invoice {
    background: var(--slate-700) !important;
    color: #fff !important;
}

.btn-invoice:hover {
    background: var(--slate-800) !important;
}

/* PAGINATION */
.pagination {
    padding: 20px;
    display: flex;
    justify-content: center;
    gap: 8px;
}

.pagination a {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    background: var(--slate-100);
    color: var(--slate-700);
    font-weight: 700;
    font-size: 14px;
    transition: all 0.2s ease;
}

.pagination a:hover {
    background: var(--primary);
    color: #fff;
}

.pagination a.active {
    background: var(--primary);
    color: #fff;
}

/* EMPTY */
.empty {
    padding: 80px 20px;
    text-align: center;
}

.empty i {
    font-size: 55px;
    color: var(--slate-300);
    margin-bottom: 15px;
}

.empty h2 {
    color: var(--slate-700);
    margin-bottom: 8px;
    font-weight: 800;
}

.empty p {
    color: var(--slate-400);
}

/* MODAL */
.confirm-modal {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.6);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 20000;
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    overflow-y: auto;
    padding: 20px 10px;
}

.confirm-box {
    width: 100%;
    max-width: 460px;
    background: #fff;
    border-radius: 24px;
    padding: 30px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
    border: 1px solid var(--slate-200);
    animation: popup 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    margin: auto;
}

@keyframes popup {
    from {
        transform: scale(0.9) translateY(20px);
        opacity: 0;
    }
    to {
        transform: scale(1) translateY(0);
        opacity: 1;
    }
}

.confirm-box h2 {
    margin: 0 0 20px 0;
    font-size: 24px;
    font-weight: 800;
    color: var(--dark);
}

.form-group {
    margin-bottom: 16px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--slate-600);
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    height: 48px;
    border: 1px solid var(--slate-200);
    border-radius: 12px;
    padding: 0 16px;
    outline: none;
    font-size: 14px;
    color: var(--slate-800);
    background: var(--slate-50);
    transition: all 0.2s ease;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: var(--primary);
    background: #fff;
}

.form-group textarea {
    height: auto !important;
    padding: 12px 16px !important;
}

.form-group select option {
    background: #fff !important;
    color: var(--dark) !important;
}

.form-group input[readonly] {
    background: var(--slate-100) !important;
    color: var(--slate-500) !important;
    cursor: not-allowed;
}

.modal-actions {
    display: flex;
    gap: 12px;
    margin-top: 24px;
}

.cancel-btn,
.submit-btn {
    flex: 1;
    height: 48px;
    border: none;
    border-radius: 12px;
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.cancel-btn {
    background: var(--slate-100);
    color: var(--slate-700);
}

.cancel-btn:hover {
    background: var(--slate-200);
}

.submit-btn {
    background: var(--success);
    color: #fff;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
}

.submit-btn:hover {
    background: #059669;
    box-shadow: 0 6px 15px rgba(16, 185, 129, 0.3);
}

/* LUXURY INVOICE MODAL */
.invoice-modal {
    position: fixed;
    inset: 0;
    background: rgba(2, 6, 23, 0.82);
    display: none;
    justify-content: center;
    align-items: center;
    padding: 25px;
    z-index: 999999;
    backdrop-filter: blur(10px);
}

.invoice-box {
    width: 100%;
    max-width: 900px;
    background: #fff;
    border-radius: 24px;
    overflow: hidden;
    animation: invoicePopup 0.35s ease;
    max-height: 95vh;
    overflow-y: auto;
    box-shadow: 0 25px 80px rgba(0, 0, 0, 0.35);
}

@keyframes invoicePopup {
    from {
        transform: translateY(40px) scale(0.92);
        opacity: 0;
    }
    to {
        transform: translateY(0) scale(1);
        opacity: 1;
    }
}

.invoice-topbar {
    background: #fff;
    color: var(--dark);
    padding: 40px;
    border-bottom: 2px solid var(--slate-100);
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 20px;
}

.resort-name {
    font-size: 28px;
    font-weight: 800;
    color: var(--primary) !important;
    margin-bottom: 4px;
}

.resort-sub {
    line-height: 1.6;
    color: var(--slate-600) !important;
    font-size: 14px;
}

.invoice-body {
    padding: 35px;
}

.invoice-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 24px;
    margin-bottom: 30px;
}

.info-card {
    background: var(--slate-50);
    border-radius: 16px;
    padding: 24px;
    border: 1px solid var(--slate-200);
}

.info-card h3 {
    margin: 0 0 15px 0;
    color: var(--dark);
    font-size: 16px;
    font-weight: 800;
}

.info-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 8px 0;
    border-bottom: 1px dashed var(--slate-200);
    font-size: 13px;
}

.info-row:last-child {
    border: none;
}

.info-label {
    color: var(--slate-500);
    font-weight: 600;
}

.info-value {
    color: var(--dark);
    font-weight: 700;
}

.invoice-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    overflow: hidden;
    border-radius: 12px;
    border: 1px solid var(--slate-200);
}

.invoice-table thead {
    background: var(--dark);
}

.invoice-table th {
    color: #fff;
    padding: 16px 20px;
    text-align: left;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.invoice-table td {
    padding: 16px 20px;
    border-bottom: 1px solid var(--slate-200);
    font-size: 14px;
    color: var(--slate-700);
}

.total-section {
    margin-top: 30px;
    display: flex;
    justify-content: flex-end;
}

.total-card {
    width: 350px;
    background: var(--slate-50);
    border-radius: 16px;
    padding: 24px;
    border: 1px solid var(--slate-200);
}

.total-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 12px;
    font-size: 14px;
    color: var(--slate-600);
}

.total-row strong {
    color: var(--dark);
}

.total-final {
    font-size: 20px;
    font-weight: 800;
    color: var(--success);
    border-top: 2px dashed var(--slate-300);
    padding-top: 14px;
    margin-top: 14px;
    margin-bottom: 0;
}

.invoice-footer {
    margin-top: 30px;
    background: var(--slate-50);
    color: var(--slate-700);
    padding: 30px;
    text-align: center;
    border-radius: 16px;
    border: 1px solid var(--slate-200);
}

.invoice-footer h2 {
    margin: 0 0 8px 0;
    font-size: 18px;
    font-weight: 800;
    color: var(--dark);
}

.invoice-footer p {
    color: var(--slate-500);
    font-size: 13px;
    margin: 0;
    line-height: 1.5;
}

/* MOBILE */

@media(max-width:768px){

    .invoice-topbar{
        padding:30px 22px;
    }

    .resort-name{
        font-size:28px;
    }

    .invoice-body{
        padding:20px;
    }

    .invoice-actions{
        padding:20px;
    }

    .total-card{
        width:100%;
    }

}

/* PRINT */

@media print{

    body *{
        visibility:hidden;
    }

    #invoicePrint,
    #invoicePrint *{
        visibility:visible;
    }

    #invoicePrint{

        position:absolute;
        left:0;
        top:0;

        width:100%;
    }

    .invoice-actions{
        display:none;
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

        <div class="page-title" style="display: flex; align-items: center; gap: 20px;">
            <div>
                <h1>Resort Bookings</h1>
                <p>Manage all resort bookings easily</p>
            </div>
            <a href="add_booking.php" class="btn" style="background: var(--primary) !important; font-size: 14px; padding: 12px 20px; border-radius: 10px; box-shadow: 0 4px 12px rgba(37,99,235,0.2); height: 46px; margin-top: 5px; display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-plus"></i> Add Booking
            </a>
        </div>
        <form method="GET" class="search-form">

    <input type="text"
    name="search"
    placeholder="Search by name or phone..."
    value="<?php echo htmlspecialchars($search); ?>">

    <input type="hidden" name="filter" value="<?php echo $filter; ?>">

    <button type="submit">
        <i class="fa-solid fa-magnifying-glass"></i>
    </button>

</form>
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

        </div>

    </div>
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
                        <th>Rooms</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Booked At</th>
                        <th>Action</th>
                        <th>Download Invoice</th>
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

<div class="room-box">

<?php

$booking_id = $row['id'];

$roomQuery = $conn->query("

SELECT rooms.name, rooms.price

FROM resort_booking_rooms

INNER JOIN rooms
ON rooms.id = resort_booking_rooms.room_id

WHERE resort_booking_rooms.booking_id = '$booking_id'

");

if($roomQuery->num_rows > 0){

    while($room = $roomQuery->fetch_assoc()){

?>

        <div class="room-item">

            <div class="room-name">
                <?php echo $room['name']; ?>
            </div>

            <div class="room-price">
                ৳<?php echo number_format($room['price']); ?>
            </div>

        </div>

<?php

    }

}else{

?>

    <span style="color:#94a3b8;">
        No Rooms
    </span>

<?php } ?>

</div>

</td>

                        <td>
                            <strong>৳<?php echo number_format($row['total']); ?></strong>
                            <?php if($row['status'] == 'confirmed' || $row['status'] == 'refunded'){ ?>
                                <div style="font-size: 11px; margin-top: 6px; color: var(--slate-600); line-height: 1.4;">
                                    <?php if($row['advance'] > 0){ ?>
                                        <div>Advance: ৳<?php echo number_format($row['advance']); ?></div>
                                    <?php } ?>
                                    <?php if($row['discount'] > 0){ ?>
                                        <div>Discount: ৳<?php echo number_format($row['discount']); ?></div>
                                    <?php } ?>
                                    <?php if($row['due'] > 0){ ?>
                                        <div style="color: var(--warning); font-weight: 700;">Due: ৳<?php echo number_format($row['due']); ?></div>
                                    <?php } else { ?>
                                        <div style="color: var(--success); font-weight: 700;">Paid</div>
                                    <?php } ?>
                                    <?php if(!empty($row['payment_method'])){ ?>
                                        <div>Method: <?php echo htmlspecialchars($row['payment_method']); ?></div>
                                    <?php } ?>
                                    <?php if(!empty($row['note'])){ ?>
                                        <div style="font-style: italic;">Note: <?php echo htmlspecialchars($row['note']); ?></div>
                                    <?php } ?>
                                </div>
                            <?php } ?>
                            
                            <?php if($row['refund_amount'] > 0){ ?>
                                <div style="font-size: 11px; margin-top: 6px; color: var(--danger); line-height: 1.4; border-top: 1px solid var(--slate-200); padding-top: 6px;">
                                    <div style="font-weight: 700;">Refunded: ৳<?php echo number_format($row['refund_amount']); ?></div>
                                    <?php if(!empty($row['refund_note'])){ ?>
                                        <div style="font-style: italic;">Note: <?php echo htmlspecialchars($row['refund_note']); ?></div>
                                    <?php } ?>
                                </div>
                            <?php } ?>
                        </td>

                        <td>

                            <span class="status <?php echo $row['status']; ?>">
                                <?php echo $row['status']; ?>
                            </span>
                            <?php if(!empty($row['confirmed_by'])){ ?>
                                <div style="font-size: 11px; margin-top: 5px; color: var(--slate-500); font-weight: 600; text-transform: none;">
                                    By: <?php echo htmlspecialchars($row['confirmed_by']); ?>
                                </div>
                            <?php } ?>

                        </td>

                        <td>
                            <?php echo date("d M Y", strtotime($row['created_at'])); ?>
                        </td>

                        <td>
                            <div class="actions">
                                <?php if($row['status'] == 'pending'){ ?>
                                    <button class="btn btn-approve openConfirmModal"
                                             data-id="<?php echo $row['id']; ?>"
                                             data-total="<?php echo $row['total']; ?>">
                                        <i class="fa-solid fa-check"></i> Approve
                                    </button>
                                    <a href="?reject=<?php echo $row['id']; ?>" class="btn btn-reject">
                                        <i class="fa-solid fa-xmark"></i> Reject
                                    </a>
                                <?php } elseif($row['status'] == 'confirmed'){ ?>
                                    <button class="btn btn-refund openRefundModal"
                                             data-id="<?php echo $row['id']; ?>"
                                             data-total="<?php echo $row['total']; ?>"
                                             data-paid="<?php echo $row['advance']; ?>">
                                        <i class="fa-solid fa-rotate-left"></i> Refund
                                    </button>
                                    <a href="?reject=<?php echo $row['id']; ?>" class="btn btn-reject">
                                        <i class="fa-solid fa-xmark"></i> Cancel
                                    </a>
                                <?php } else { ?>
                                    <span style="color: var(--slate-400);">—</span>
                                <?php } ?>
                            </div>
                        </td>
                        <!-- DOWNLOAD INVOICE -->
<td>

                                 <button
                                 class="btn btn-invoice"
                                 onclick='openInvoice(
                                 <?php echo json_encode($row["id"]); ?>,
                                 <?php echo json_encode($row["name"]); ?>,
                                 <?php echo json_encode($row["phone"]); ?>,
                                 <?php echo json_encode($row["guests"]); ?>,
                                 <?php echo json_encode($row["checkin"]); ?>,
                                 <?php echo json_encode($row["checkout"]); ?>,
                                 <?php echo json_encode($row["total"]); ?>,
                                 <?php echo json_encode($row["status"]); ?>,
                                 <?php echo json_encode($row["subtotal"] ?? 0); ?>,
                                 <?php echo json_encode($row["resort_discount"] ?? 0); ?>,
                                 <?php echo json_encode($row["coupon_code"] ?? ""); ?>,
                                 <?php echo json_encode($row["coupon_discount"] ?? 0); ?>,
                                 <?php echo json_encode($row["tax_amount"] ?? 0); ?>
                                 )'
                                 >

                                 <i class="fa-solid fa-file-invoice"></i>
                                 Invoice

                                 </button>

</td>

                    </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="10">

                            <div class="empty">

                                <i class="fa-solid fa-calendar-xmark"></i>

                                <h2>No Bookings Found</h2>

                                <p>No bookings available right now.</p>

                            </div>

                        </td>
                        
                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

        <!-- PAGINATION -->

        <?php if($totalPages > 1){ ?>

        <div class="pagination">

            <?php for($i=1; $i<=$totalPages; $i++){ ?>

                <a href="?filter=<?php echo $filter; ?>&page=<?php echo $i; ?>"
                class="<?php if($page==$i) echo 'active'; ?>">

                    <?php echo $i; ?>

                </a>

            <?php } ?>

        </div>

        <?php } ?>

    </div>

</div>
<!-- CONFIRM MODAL -->
<div class="confirm-modal" id="confirmModal">
    <div class="confirm-box">
        <h2>Confirm Booking</h2>
        <form method="POST" action="confirm_booking.php">
            <input type="hidden" name="booking_id" id="bookingId">

            <div class="form-group">
                <label>Total Amount</label>
                <input type="text" id="totalAmount" readonly>
            </div>

            <div class="form-group">
                <label>Advance Amount</label>
                <input type="number" name="advance" id="advanceInput" value="0" required>
            </div>

            <div class="form-group">
                <label>Discount Amount</label>
                <input type="number" name="discount" id="discountInput" value="0">
            </div>

            <div class="form-group">
                <label>Due Amount</label>
                <input type="text" name="due" id="dueInput" readonly>
            </div>

            <div class="form-group">
                <label>Payment Method</label>
                <select name="payment_method" id="paymentMethodInput">
                    <option value="bKash">bKash</option>
                    <option value="Nagad">Nagad</option>
                    <option value="Rocket">Rocket</option>
                    <option value="Cash">Cash</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Card">Card</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label>Note / Remarks</label>
                <input type="text" name="note" id="noteInput" placeholder="Optional notes...">
            </div>

            <div class="modal-actions">
                <button type="button" class="cancel-btn" id="closeModal">Cancel</button>
                <button type="submit" class="submit-btn">Confirm Booking</button>
            </div>
        </form>
    </div>
</div>

<!-- REFUND MODAL -->
<div class="confirm-modal" id="refundModal">
    <div class="confirm-box">
        <h2>Refund Booking</h2>
        <form method="POST" action="refund_booking.php">
            <input type="hidden" name="booking_id" id="refundBookingId">

            <div class="form-group">
                <label>Refund Amount</label>
                <input type="number" name="refund_amount" id="refundAmountInput" step="0.01" required>
            </div>

            <div class="form-group">
                <label>Refund Note / Remarks</label>
                <textarea name="refund_note" id="refundNoteInput" placeholder="Reason for refund..." style="width:100%; height:80px; padding:12px; border-radius:12px; border:1px solid var(--slate-200); outline:none; background:var(--slate-50); font-family:inherit;" required></textarea>
            </div>

            <div class="modal-actions">
                <button type="button" class="cancel-btn" id="closeRefundModal">Cancel</button>
                <button type="submit" class="submit-btn" style="background: var(--danger); box-shadow:0 4px 12px rgba(239, 68, 68, 0.2);">Process Refund</button>
            </div>
        </form>
    </div>
</div>


<!-- =========================
LUXURY INVOICE MODAL
========================= -->

<div class="invoice-modal" id="invoiceModal">

<div class="invoice-box" id="invoicePrint">

    <!-- TOP -->
    <div class="invoice-topbar">
        <div>
            <div class="resort-name">
                <i class="fa-solid fa-umbrella-beach"></i> Beach Bindhu Resort
            </div>
            <div class="resort-sub">
                Saintmartin Island, Bangladesh<br>
                Premium Sea View Eco Resort<br>
                Phone: +8801800000000 | Email: info@beachbindhu.com
            </div>
        </div>
        <div style="text-align: right;">
            <h1 style="font-size: 32px; font-weight: 800; color: var(--dark); margin: 0 0 8px 0; letter-spacing: -0.5px;">INVOICE</h1>
            <div style="font-weight: 700; color: var(--slate-500); font-size: 14px;">Invoice #<span id="inv_id"></span></div>
        </div>
    </div>

    <!-- BODY -->
    <div class="invoice-body">

        <div class="invoice-grid">

            <!-- GUEST -->
            <div class="info-card">

                <h3>Guest Details</h3>

                <div class="info-row">
                    <div class="info-label">Guest Name</div>
                    <div class="info-value" id="inv_name"></div>
                </div>

                <div class="info-row">
                    <div class="info-label">Phone</div>
                    <div class="info-value" id="inv_phone"></div>
                </div>

                <div class="info-row">
                    <div class="info-label">Guests</div>
                    <div class="info-value" id="inv_guests"></div>
                </div>

            </div>

            <!-- GUEST -->
            <div class="info-card">

                <h3>Booking Details</h3>

                <div class="info-row">
                    <div class="info-label">Invoice ID</div>
                    <div class="info-value">#<span id="inv_id_card"></span></div>
                </div>

                <div class="info-row">
                    <div class="info-label">Check In</div>
                    <div class="info-value" id="inv_checkin"></div>
                </div>

                <div class="info-row">
                    <div class="info-label">Check Out</div>
                    <div class="info-value" id="inv_checkout"></div>
                </div>

                <div class="info-row">
                    <div class="info-label">Status</div>
                    <div class="info-value" id="inv_status"></div>
                </div>

            </div>

        </div>

        <!-- TABLE -->
        <table class="invoice-table">

            <thead>

                <tr>

                    <th>Service</th>
                    <th>Description</th>
                    <th>Amount</th>

                </tr>

            </thead>

            <tbody>

                <tr>

                    <td>Luxury Resort Booking</td>

                    <td>
                        Beach Bindhu Eco Resort Stay
                    </td>

                    <td>
                        ৳<span id="inv_total"></span>
                    </td>

                </tr>

            </tbody>

        </table>

        <!-- TOTAL -->
        <div class="total-section">

            <div class="total-card">

                <div class="total-row">

                    <span>Room Subtotal</span>

                    <strong>
                        ৳<span id="inv_sub"></span>
                    </strong>

                </div>

                <div class="total-row" id="inv_resort_discount_row">

                    <span>Resort Discount</span>

                    <strong style="color: #dc2626;">-৳<span id="inv_resort_discount">0</span></strong>

                </div>

                <div class="total-row" id="inv_coupon_discount_row">

                    <span>Coupon Discount (<span id="inv_coupon_code">N/A</span>)</span>

                    <strong style="color: #dc2626;">-৳<span id="inv_coupon_discount">0</span></strong>

                </div>

                <div class="total-row">

                    <span>Tax</span>

                    <strong>+৳<span id="inv_tax">0</span></strong>

                </div>

                <div class="total-row total-final">

                    <span>Total</span>

                    <span>
                        ৳<span id="inv_total2"></span>
                    </span>

                </div>

            </div>

        </div>

        <!-- FOOTER -->
        <div class="invoice-footer">

            <h2>
                Thank You For Staying With Us
            </h2>

            <p>

                We hope you enjoyed your experience at
                Beach Bindhu Eco Resort, Saintmartin.

                <br><br>

                We look forward to welcoming you again.

            </p>

        </div>

    </div>

    <!-- BUTTONS -->
    <div class="invoice-actions">

        <button
        class="invoice-btn print-btn"
        onclick="downloadInvoice()">

            <i class="fa-solid fa-download"></i>
            Download Invoice

        </button>

        <button
        class="invoice-btn close-invoice"
        onclick="closeInvoice()">

            <i class="fa-solid fa-xmark"></i>
            Close

        </button>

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
<script>

/* ELEMENTS */
const modal = document.getElementById('confirmModal');
const bookingId = document.getElementById('bookingId');
const totalAmount = document.getElementById('totalAmount');
const advanceInput = document.getElementById('advanceInput');
const discountInput = document.getElementById('discountInput');
const dueInput = document.getElementById('dueInput');
const paymentMethodInput = document.getElementById('paymentMethodInput');
const noteInput = document.getElementById('noteInput');

/* OPEN CONFIRM */
document.querySelectorAll('.openConfirmModal').forEach(btn=>{
    btn.onclick = ()=>{
        modal.style.display = 'flex';
        const id = btn.dataset.id;
        const total = parseFloat(btn.dataset.total);
        bookingId.value = id;
        totalAmount.value = total;
        dueInput.value = total;
        advanceInput.value = '0';
        discountInput.value = '0';
        paymentMethodInput.value = 'bKash';
        noteInput.value = '';
    }
});

/* CALCULATE DUE */
function calculateDue() {
    const total = parseFloat(totalAmount.value) || 0;
    const advance = parseFloat(advanceInput.value) || 0;
    const discount = parseFloat(discountInput.value) || 0;
    dueInput.value = Math.max(0, total - advance - discount);
}
advanceInput.addEventListener('input', calculateDue);
discountInput.addEventListener('input', calculateDue);

/* CLOSE CONFIRM */
document.getElementById('closeModal').onclick = ()=>{
    modal.style.display = 'none';
}

/* REFUND MODAL ELEMENTS */
const refundModal = document.getElementById('refundModal');
const refundBookingId = document.getElementById('refundBookingId');
const refundAmountInput = document.getElementById('refundAmountInput');
const refundNoteInput = document.getElementById('refundNoteInput');

/* OPEN REFUND */
document.querySelectorAll('.openRefundModal').forEach(btn => {
    btn.onclick = () => {
        refundModal.style.display = 'flex';
        refundBookingId.value = btn.dataset.id;
        refundAmountInput.value = btn.dataset.paid;
        refundNoteInput.value = '';
    }
});

/* CLOSE REFUND */
document.getElementById('closeRefundModal').onclick = ()=>{
    refundModal.style.display = 'none';
}

/* OUTSIDE CLICK */
window.onclick = (e)=>{
    if(e.target == modal){
        modal.style.display = 'none';
    }
    if(e.target == refundModal){
        refundModal.style.display = 'none';
    }
}

</script>
<script>

function openInvoice(
id,
name,
phone,
guests,
checkin,
checkout,
total,
status,
subtotal,
resort_discount,
coupon_code,
coupon_discount,
tax_amount
){

    document.getElementById('invoiceModal')
    .style.display='flex';

    document.getElementById('inv_id').innerText=id;
    if (document.getElementById('inv_id_card')) {
        document.getElementById('inv_id_card').innerText=id;
    }
    document.getElementById('inv_name').innerText=name;
    document.getElementById('inv_phone').innerText=phone;
    document.getElementById('inv_guests').innerText=guests;
    document.getElementById('inv_checkin').innerText=checkin;
    document.getElementById('inv_checkout').innerText=checkout;
    document.getElementById('inv_status').innerText=status;

    document.getElementById('inv_total').innerText=
    Number(total).toLocaleString();

    // If subtotal is 0 or null, fallback to total
    let sub = parseFloat(subtotal) || parseFloat(total);
    document.getElementById('inv_sub').innerText=
    Number(sub).toLocaleString();

    // Resort Discount
    let res_disc = parseFloat(resort_discount) || 0;
    document.getElementById('inv_resort_discount').innerText = Number(res_disc).toLocaleString();
    if (res_disc <= 0) {
        document.getElementById('inv_resort_discount_row').style.display = 'none';
    } else {
        document.getElementById('inv_resort_discount_row').style.display = 'flex';
    }

    // Coupon Discount
    let coup_disc = parseFloat(coupon_discount) || 0;
    document.getElementById('inv_coupon_discount').innerText = Number(coup_disc).toLocaleString();
    document.getElementById('inv_coupon_code').innerText = coupon_code ? coupon_code : 'N/A';
    if (coup_disc <= 0) {
        document.getElementById('inv_coupon_discount_row').style.display = 'none';
    } else {
        document.getElementById('inv_coupon_discount_row').style.display = 'flex';
    }

    // Tax
    let tax = parseFloat(tax_amount) || 0;
    document.getElementById('inv_tax').innerText = Number(tax).toLocaleString();

    document.getElementById('inv_total2').innerText=
    Number(total).toLocaleString();

}

function closeInvoice(){

    document.getElementById('invoiceModal')
    .style.display='none';

}

function downloadInvoice(){

    window.print();

}

/* OUTSIDE CLICK */

window.addEventListener('click',function(e){

    let modal =
    document.getElementById('invoiceModal');

    if(e.target === modal){

        modal.style.display='none';

    }

});

</script>
</body>
</html>