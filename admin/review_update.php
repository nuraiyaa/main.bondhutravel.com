<?php
include '../config/config.php';

$id = $_POST['id'];
$name = $_POST['name'];
$role = $_POST['role'];
$review = $_POST['review'];
$status = $_POST['status'];

if(!empty($_FILES['image']['name'])){
    $image = time()."_".$_FILES['image']['name'];
    move_uploaded_file($_FILES['image']['tmp_name'], "../assets/images/reviews/".$image);

    $mysqli->query("UPDATE reviews SET 
    name='$name',role='$role',review='$review',status='$status',image='$image'
    WHERE id=$id");

}else{
    $mysqli->query("UPDATE reviews SET 
    name='$name',role='$role',review='$review',status='$status'
    WHERE id=$id");
}

header("Location: trip_review.php");