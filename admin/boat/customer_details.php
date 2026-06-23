<?php
include "config.php";

$phone = $_GET['phone'];

$res = $conn->query("SELECT * FROM boat_bookings WHERE phone='$phone' ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Customer Details</title>
<style>
body{font-family:sans-serif;background:#f4f7fb;padding:30px;}
.box{background:#fff;padding:20px;border-radius:15px;}
table{width:100%;border-collapse:collapse;}
td,th{padding:10px;border-bottom:1px solid #eee;}
</style>
</head>

<body>

<div class="box">
<h2>Customer History (<?= $phone ?>)</h2>

<table>
<tr>
<th>ID</th>
<th>Room</th>
<th>Destination</th>
<th>Date</th>
<th>Persons</th>
<th>Total</th>
<th>Status</th>
</tr>

<?php while($row = $res->fetch_assoc()){ ?>
<tr>
<td>#<?= $row['id'] ?></td>
<td><?= $row['room_name'] ?></td>
<td><?= $row['destination'] ?></td>
<td><?= $row['checkin'] ?></td>
<td><?= $row['person'] ?></td>
<td>৳ <?= number_format($row['total']) ?></td>
<td><?= $row['status'] ?></td>
</tr>
<?php } ?>

</table>

</div>

</body>
</html>