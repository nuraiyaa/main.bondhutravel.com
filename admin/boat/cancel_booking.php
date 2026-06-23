<?php

include "config.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

$id = $_GET['id'];

$conn->query("
UPDATE boat_bookings
SET status='Cancelled'
WHERE id='$id'
");

header("Location: bookings.php");
exit;

?>