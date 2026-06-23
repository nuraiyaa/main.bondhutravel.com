<?php
include '../config/config.php';

$name = $_POST['name'];
$role = $_POST['role'];
$review = $_POST['review'];

$image = time()."_".$_FILES['image']['name'];
move_uploaded_file($_FILES['image']['tmp_name'], "../assets/images/reviews/".$image);

$mysqli->query("INSERT INTO reviews (name,role,review,image,status)
VALUES ('$name','$role','$review','$image','active')");

header("Location: trip_review.php");