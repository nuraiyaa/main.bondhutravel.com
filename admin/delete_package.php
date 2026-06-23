<?php
session_start();
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}
include '../config/config.php';

$id = intval($_GET['id'] ?? 0);

if(!$id){
    header("Location: trip_package.php");
    exit;
}

/* GET IMAGE */
$res = $mysqli->query("SELECT image FROM packages WHERE id=$id");
$data = $res->fetch_assoc();

if($data){
    if(!empty($data['image'])){
        $path = "../assets/images/packages/".$data['image'];
        if(file_exists($path)){
            unlink($path);
        }
    }

    $mysqli->query("DELETE FROM packages WHERE id=$id");
}

header("Location: trip_package.php");
exit;
?>