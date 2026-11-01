<?php
include 'config.php';

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| PAGINATION
|--------------------------------------------------------------------------
*/

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

$limit = 20;
$offset = ($page - 1) * $limit;

/*
|--------------------------------------------------------------------------
| SEARCH
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');

$where = "WHERE (resort_id = 1 OR resort_id IS NULL OR resort_id = 0)";

if(!empty($search)){

    $search = $conn->real_escape_string($search);

    $where = "
    WHERE (resort_id = 1 OR resort_id IS NULL OR resort_id = 0) AND (name LIKE '%$search%'
    OR phone LIKE '%$search%')
    ";
}

/*
|--------------------------------------------------------------------------
| TOTAL ROWS
|--------------------------------------------------------------------------
*/

$countQuery = $conn->query("
SELECT COUNT(DISTINCT phone) as total
FROM resort_booking
$where
");

$totalRows = $countQuery->fetch_assoc()['total'];

$totalPages = ceil($totalRows / $limit);

/*
|--------------------------------------------------------------------------
| FETCH CUSTOMERS
|--------------------------------------------------------------------------
*/

$query = "
SELECT *
FROM resort_booking
$where
GROUP BY phone
ORDER BY id DESC
LIMIT $limit OFFSET $offset
";

$result = $conn->query($query);

?>

<!DOCTYPE html>
<html>
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Customers - Bondhu Travel</title>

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
    font-size:32px;
    color:#0f172a;
}

.page-title p{
    color:#64748b;
    margin-top:5px;
}

/* SEARCH */

.search-form{
    display:flex;
    align-items:center;
    background:#fff;
    border-radius:16px;
    overflow:hidden;
    border:1px solid #dbeafe;
    min-width:340px;
}

.search-form input{
    flex:1;
    border:none;
    outline:none;
    padding:15px;
    font-size:14px;
}

.search-form button{
    width:55px;
    height:52px;
    border:none;
    background:#2563eb;
    color:#fff;
    cursor:pointer;
    font-size:16px;
}

/* SMS */

.sms-card{
    background:#fff;
    border-radius:22px;
    padding:25px;
    margin-bottom:25px;
    box-shadow:0 10px 30px rgba(0,0,0,0.05);
}

.sms-card h3{
    margin-bottom:18px;
    color:#0f172a;
}

.sms-form{
    display:grid;
    gap:15px;
}

.sms-form textarea{
    width:100%;
    height:120px;
    border:1px solid #dbeafe;
    border-radius:16px;
    padding:15px;
    outline:none;
    resize:none;
    font-size:14px;
}

.sms-actions{
    display:flex;
    gap:12px;
    flex-wrap:wrap;
}

.sms-btn{
    padding:14px 22px;
    border:none;
    border-radius:14px;
    font-weight:700;
    cursor:pointer;
    color:#fff;
}

.send-selected{
    background:#2563eb;
}

.send-all{
    background:#16a34a;
}

/* TABLE */

.table-card{
    background:#fff;
    border-radius:22px;
    overflow:hidden;
    box-shadow:0 10px 30px rgba(0,0,0,0.05);
}

.table-responsive{
    overflow-x:auto;
}

table{
    width:100%;
    border-collapse:collapse;
}

table thead{
    background:#0f172a;
}

table thead th{
    color:#fff;
    padding:18px;
    text-align:left;
    font-size:14px;
}

table tbody tr{
    border-bottom:1px solid #f1f5f9;
    cursor:pointer;
    transition:0.3s;
}

table tbody tr:hover{
    background:#f8fafc;
}

table tbody td{
    padding:18px;
    color:#334155;
}

.customer-name{
    font-weight:700;
    margin-bottom:5px;
}

.customer-phone{
    color:#64748b;
    font-size:14px;
}

/* STATUS */

.badge{
    padding:8px 14px;
    border-radius:50px;
    font-size:13px;
    font-weight:700;
}

.total-booking{
    background:#dbeafe;
    color:#2563eb;
}

/* PAGINATION */

.pagination{
    padding:25px;
    display:flex;
    justify-content:center;
    gap:10px;
    flex-wrap:wrap;
}

.pagination a{
    width:42px;
    height:42px;
    border-radius:12px;
    display:flex;
    align-items:center;
    justify-content:center;
    text-decoration:none;
    background:#f1f5f9;
    color:#0f172a;
    font-weight:700;
}

.pagination a.active{
    background:#2563eb;
    color:#fff;
}

/* MODAL */

.modal{
    position:fixed;
    inset:0;
    background:rgba(15,23,42,0.7);
    display:none;
    align-items:center;
    justify-content:center;
    z-index:9999;
    padding:20px;
}

.modal-content{
    width:100%;
    max-width:700px;
    background:#fff;
    border-radius:28px;
    overflow:hidden;
    animation:popup 0.3s ease;
}

@keyframes popup{

    from{
        transform:scale(0.9);
        opacity:0;
    }

    to{
        transform:scale(1);
        opacity:1;
    }

}

.modal-top{
    background:linear-gradient(135deg,#2563eb,#1d4ed8);
    padding:35px;
    color:#fff;
    position:relative;
}

.close-modal{
    position:absolute;
    top:20px;
    right:20px;
    width:40px;
    height:40px;
    border:none;
    border-radius:12px;
    background:rgba(255,255,255,0.15);
    color:#fff;
    cursor:pointer;
    font-size:18px;
}

.modal-body{
    padding:30px;
}

.info-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
}

.info-card{
    background:#f8fafc;
    border-radius:18px;
    padding:20px;
}

.info-card h4{
    color:#64748b;
    margin-bottom:10px;
    font-size:13px;
}

.info-card p{
    color:#0f172a;
    font-weight:700;
}

@media (max-width: 768px) {
    .page {
        padding: 12px 4px;
    }
    .page-top {
        flex-direction: column;
        align-items: stretch;
        gap: 14px;
    }
    .page-title h1 {
        font-size: 22px;
    }
    .search-form {
        min-width: unset;
        width: 100%;
    }
    .sms-card {
        padding: 16px 12px;
        border-radius: 16px;
    }
    .sms-actions {
        flex-direction: column;
    }
    .sms-btn {
        width: 100%;
        text-align: center;
    }
    .table-card {
        border-radius: 16px;
    }
    .modal-content {
        max-width: 100%;
        border-radius: 16px;
    }
    .modal-top {
        padding: 20px 16px;
    }
    .modal-body {
        padding: 16px 12px;
    }
    .info-grid {
        grid-template-columns: 1fr;
        gap: 12px;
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
            <h1>Customers</h1>
            <p>Manage all resort customers easily</p>
        </div>

        <form method="GET" class="search-form">

            <input type="text"
            name="search"
            placeholder="Search by name or phone..."
            value="<?php echo htmlspecialchars($search); ?>">

            <button>
                <i class="fa-solid fa-magnifying-glass"></i>
            </button>

        </form>

    </div>

    <!-- SMS -->

    <div class="sms-card">

        <h3>Send Promotional SMS</h3>

        <form class="sms-form" id="smsForm">

    <textarea
    id="smsMessage"
    placeholder="Write your promotional message here..."
    required></textarea>

    <div class="sms-actions">

        <button
        type="button"
        class="sms-btn send-selected"
        id="sendSelectedBtn">

            <i class="fa-solid fa-paper-plane"></i>
            Send To Selected

        </button>

        <button
        type="button"
        class="sms-btn send-all"
        id="sendAllBtn">

            <i class="fa-solid fa-bullhorn"></i>
            Send To All Customers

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
                        <th>
                            <input type="checkbox" id="selectAll">
                        </th>
                        <th>#ID</th>
                        <th>Customer</th>
                        <th>Total Bookings</th>
                        <th>Last Booking</th>
                    </tr>

                </thead>

                <tbody>

                <?php if($result->num_rows > 0){ ?>

                    <?php while($row = $result->fetch_assoc()){ 

                    $phone = $row['phone'];

                    $bookingCount = $conn->query("
                    SELECT COUNT(*) as total
                    FROM resort_booking
                    WHERE phone='$phone'
                    ")->fetch_assoc()['total'];

                    ?>

                    <tr class="customer-row"

                    data-name="<?php echo $row['name']; ?>"
                    data-phone="<?php echo $row['phone']; ?>"
                    data-guests="<?php echo $row['guests']; ?>"
                    data-checkin="<?php echo $row['checkin']; ?>"
                    data-checkout="<?php echo $row['checkout']; ?>"
                    data-total="<?php echo $row['total']; ?>"
                    data-status="<?php echo $row['status']; ?>"

                    >

                        <td>

                            <input type="checkbox"
                            class="customer-checkbox"
                            value="<?php echo $row['phone']; ?>">

                        </td>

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

                            <span class="badge total-booking">
                                <?php echo $bookingCount; ?> Bookings
                            </span>

                        </td>

                        <td>
                            <?php echo date("d M Y", strtotime($row['created_at'])); ?>
                        </td>

                    </tr>

                    <?php } ?>

                <?php } ?>

                </tbody>

            </table>

        </div>

        <!-- PAGINATION -->

        <?php if($totalPages > 1){ ?>

        <div class="pagination">

            <?php for($i=1; $i<=$totalPages; $i++){ ?>

                <a href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>"
                class="<?php if($page==$i) echo 'active'; ?>">

                    <?php echo $i; ?>

                </a>

            <?php } ?>

        </div>

        <?php } ?>

    </div>

</div>

</div>

<!-- MODAL -->

<div class="modal" id="customerModal">

    <div class="modal-content">

        <div class="modal-top">

            <button class="close-modal" id="closeModal">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <h1 id="modalName"></h1>
            <p id="modalPhone"></p>

        </div>

        <div class="modal-body">

            <div class="info-grid">

                <div class="info-card">

                    <h4>Guests</h4>
                    <p id="modalGuests"></p>

                </div>

                <div class="info-card">

                    <h4>Checkin</h4>
                    <p id="modalCheckin"></p>

                </div>

                <div class="info-card">

                    <h4>Checkout</h4>
                    <p id="modalCheckout"></p>

                </div>

                <div class="info-card">

                    <h4>Total Amount</h4>
                    <p id="modalTotal"></p>

                </div>

                <div class="info-card">

                    <h4>Status</h4>
                    <p id="modalStatus"></p>

                </div>

            </div>

        </div>

    </div>

</div>

<script>

/* TOGGLE */

const toggleBtn = document.getElementById('toggle-btn');
const sidebar = document.getElementById('sidebar');
const topbar = document.querySelector('.topbar');
const main = document.querySelector('.main');

toggleBtn.onclick = function(){

    sidebar.classList.toggle('close');
    topbar.classList.toggle('expand');
    main.classList.toggle('expand');

}

/* MODAL */

const rows = document.querySelectorAll('.customer-row');
const modal = document.getElementById('customerModal');

rows.forEach(row => {

    row.addEventListener('click', function(e){

        if(e.target.type === 'checkbox'){
            return;
        }

        modal.style.display = 'flex';

        document.getElementById('modalName').innerText =
        this.dataset.name;

        document.getElementById('modalPhone').innerText =
        this.dataset.phone;

        document.getElementById('modalGuests').innerText =
        this.dataset.guests;

        document.getElementById('modalCheckin').innerText =
        this.dataset.checkin;

        document.getElementById('modalCheckout').innerText =
        this.dataset.checkout;

        document.getElementById('modalTotal').innerText =
        '৳' + this.dataset.total;

        document.getElementById('modalStatus').innerText =
        this.dataset.status;

    });

});

/* CLOSE */

document.getElementById('closeModal').onclick = function(){
    modal.style.display = 'none';
}

window.onclick = function(e){

    if(e.target == modal){
        modal.style.display = 'none';
    }

}

/* SELECT ALL */

document.getElementById('selectAll').onclick = function(){

    const checkboxes =
    document.querySelectorAll('.customer-checkbox');

    checkboxes.forEach(cb => {
        cb.checked = this.checked;
    });

}

</script>
<script>

/* SEND SELECTED */
document
.getElementById('sendSelectedBtn')

.onclick = async function(){

    const message =
    document.getElementById('smsMessage').value;

    if(message.trim() == ''){
        alert('Write SMS message');
        return;
    }

    let phones = [];

    document
    .querySelectorAll('.customer-checkbox:checked')

    .forEach(cb => {

        phones.push(cb.value);

    });

    if(phones.length == 0){

        alert('Select customers first');

        return;
    }

    sendSMS(phones, message);

}

/* SEND ALL */
document
.getElementById('sendAllBtn')

.onclick = function(){

    const message =
    document.getElementById('smsMessage').value;

    if(message.trim() == ''){
        alert('Write SMS message');
        return;
    }

    let phones = [];

    document
    .querySelectorAll('.customer-checkbox')

    .forEach(cb => {

        phones.push(cb.value);

    });

    sendSMS(phones, message);

}

/* SEND FUNCTION */
async function sendSMS(phones, message){

    try{

        const response = await fetch(
            'send_bulk_sms.php',
            {

                method:'POST',

                headers:{
                    'Content-Type':'application/json'
                },

                body:JSON.stringify({

                    phones:phones,
                    message:message

                })

            }
        );

        const data = await response.json();

        alert(

            'SMS Sent: '
            + data.success +

            '\nFailed: '
            + data.failed

        );

    }catch(err){

        alert('SMS sending failed');

        console.log(err);

    }

}

</script>
</body>
</html>