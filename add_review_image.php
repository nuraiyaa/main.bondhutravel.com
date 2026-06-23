<?php
include 'config/config.php';

if(isset($_POST['submit'])){

    $image = $_FILES['image']['name'];
    $tmp = $_FILES['image']['tmp_name'];

    move_uploaded_file($tmp, "assets/images/reviews/".$image);

    mysqli_query($mysqli, "INSERT INTO review_images (image) VALUES ('$image')");

    header("Location: review_images.php");
}
?>

<form method="POST" enctype="multipart/form-data">
    <input type="file" name="image" required>
    <button name="submit">Upload Review</button>
</form>