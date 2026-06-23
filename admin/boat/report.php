<?php
include "config.php";

$from = $_GET['from'];
$to   = $_GET['to'];

$query = "
SELECT * FROM boat_bookings
WHERE DATE(created_at) BETWEEN '$from' AND '$to'
ORDER BY id DESC
";

$res = $conn->query($query);
?>

<h2>Report (<?php echo $from ?> → <?php echo $to ?>)</h2>

<table border="1" cellpadding="10">
<tr>
<th>Name</th>
<th>Phone</th>
<th>Total</th>
<th>Status</th>
<th>Date</th>
</tr>

<?php while($row = $res->fetch_assoc()){ ?>
<tr>
<td><?= $row['name'] ?></td>
<td><?= $row['phone'] ?></td>
<td>৳ <?= $row['total'] ?></td>
<td><?= $row['status'] ?></td>
<td><?= $row['created_at'] ?></td>
</tr>
<?php } ?>

</table>

<a href="export.php?from=<?=$from?>&to=<?=$to?>">⬇ Download CSV</a>