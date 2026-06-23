<?php
include 'config/config.php';

$category = $_POST['category'];
$name = $_POST['name'];
$review = $_POST['review'];

/* PROFILE IMAGE */
$img = $_FILES['image']['name'];
move_uploaded_file($_FILES['image']['tmp_name'], "uploads/".$img);

/* TRAVEL IMAGES */
$travel_images = [];

foreach($_FILES['travel_images']['tmp_name'] as $key=>$tmp){
    $filename = time().$_FILES['travel_images']['name'][$key];
    move_uploaded_file($tmp, "uploads/".$filename);
    $travel_images[] = $filename;
}

$travel_images_json = json_encode($travel_images);

/* ROUTING BASED ON CATEGORY */
if($category == "resort"){
    mysqli_query($mysqli, "INSERT INTO resort_review(name,image,review,travel_images) 
    VALUES('$name','$img','$review','$travel_images_json')");
}
elseif($category == "boat"){
    mysqli_query($mysqli, "INSERT INTO boat_review(name,image,review,travel_images) 
    VALUES('$name','$img','$review','$travel_images_json')");
}
else{
    mysqli_query($mysqli, "INSERT INTO reviews(name,review,image) 
    VALUES('$name','$review','$img')");
}

header("Location: index.php");
?>