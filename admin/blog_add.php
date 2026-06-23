<?php
include '../config/config.php';

$title = $_POST['title'];
$author = $_POST['author'];
$content = $_POST['content'];

/* IMAGE UPLOAD */
$image = $_FILES['image']['name'];

/* 🔥 UNIQUE NAME (IMPORTANT) */
$imageName = time() . "_" . $image;

/* ✅ सही path */
$target = "../assets/images/blog/" . $imageName;

move_uploaded_file($_FILES['image']['tmp_name'], $target);

/* INSERT */
$mysqli->query("INSERT INTO blogs 
(title,image,author,content,status,created_at)
VALUES ('$title','$imageName','$author','$content','active', NOW())");

header("Location: trip_blog.php");
?>