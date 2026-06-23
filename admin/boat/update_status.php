<?php 
include "config.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}

// ===== VALIDATE INPUT =====
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$status = $_GET['status'] ?? '';

// allowed status list
$allowed = ['Pending','Confirmed','Cancelled'];

if(!$id || !in_array($status, $allowed)){
    die("Invalid request");
}

// ===== UPDATE (Prepared Statement) =====
$stmt = $conn->prepare("UPDATE boat_bookings SET status=? WHERE id=?");
$stmt->bind_param("si", $status, $id);

if($stmt->execute()){
    // success
    header("Location: bookings.php?success=1");
    exit();
}else{
    die("Update failed");
}