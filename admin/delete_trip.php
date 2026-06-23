<?php
session_start();
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}
include '../config/config.php';

$id = intval($_GET['id'] ?? 0);

if(!$id){
    header("Location: trips.php");
    exit;
}

/* FETCH IMAGE */
$result = $mysqli->query("SELECT image FROM trips WHERE id=$id");
$trip = $result->fetch_assoc();

if(!$trip){
    header("Location: trips.php");
    exit;
}

/* DELETE IMAGE */
if(!empty($trip['image'])){
    $path = "../assets/images/trip/" . $trip['image'];

    if(file_exists($path)){
        unlink($path);
    }
}

/* DELETE DATA */
$mysqli->query("DELETE FROM trips WHERE id=$id");

/* REDIRECT */
header("Location: trips.php");
exit;
?>