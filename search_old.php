<?php
include 'config/config.php';

$destination = $_GET['destination'] ?? '';
$checkin = $_GET['checkin'] ?? '';
?>

<h2>Available Rooms</h2>
<p><?= $destination ?> | <?= $checkin ?></p>

<div class="room-grid">

<?php for($i=1; $i<=12; $i++): ?>

    <?php
    // 🔥 CHECK BOOKING
    $check = $mysqli->query("
        SELECT * FROM boat_bookings 
        WHERE room_no = $i 
        AND checkin = '$checkin'
        AND destination = '$destination'
    ");

    $isBooked = $check->num_rows > 0;
    ?>

    <?php if(!$isBooked): ?>
        <div class="room-card available">
            <h3>Room <?= $i ?></h3>
            <p>Available</p>
        </div>
    <?php else: ?>
        <div class="room-card not-available">
            <h3>Room <?= $i ?></h3>
            <p>Not Available</p>
        </div>
    <?php endif; ?>

<?php endfor; ?>

</div>
<style>
    .available{
    background:rgba(0,255,150,0.1);
    border:1px solid rgba(0,255,150,0.4);
}

.not-available{
    background:rgba(255,0,0,0.1);
    border:1px solid rgba(255,0,0,0.4);
    opacity:0.6;
}
</style>