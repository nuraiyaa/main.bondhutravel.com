<?php
include '../config/config.php';

$id = intval($_POST['id']);
$title = $_POST['title'];
$author = $_POST['author'];
$content = $_POST['content'];
$status = $_POST['status'];

/* 🔥 CURRENT IMAGE FETCH */
$get = $mysqli->query("SELECT image FROM blogs WHERE id=$id");
$old = $get->fetch_assoc();
$oldImage = $old['image'];

/* IMAGE UPDATE */
if(!empty($_FILES['image']['name'])){

    $image = basename($_FILES['image']['name']);

    /* 🔥 UNIQUE NAME */
    $newImage = time() . "_" . $image;

    $target = "../assets/images/blog/" . $newImage;

    /* 🔐 FILE TYPE CHECK */
    $ext = strtolower(pathinfo($newImage, PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','webp'];

    if(!in_array($ext, $allowed)){
        die("Invalid image type");
    }

    /* UPLOAD */
    move_uploaded_file($_FILES['image']['tmp_name'], $target);

    /* 🔥 DELETE OLD IMAGE */
    if(!empty($oldImage) && file_exists("../assets/images/blog/".$oldImage)){
        unlink("../assets/images/blog/".$oldImage);
    }

    /* UPDATE WITH IMAGE */
    $mysqli->query("UPDATE blogs SET 
        title='$title',
        author='$author',
        content='$content',
        status='$status',
        image='$newImage'
        WHERE id=$id");

}else{

    /* UPDATE WITHOUT IMAGE */
    $mysqli->query("UPDATE blogs SET 
        title='$title',
        author='$author',
        content='$content',
        status='$status'
        WHERE id=$id");
}

header("Location: trip_blog.php");
exit;
?>