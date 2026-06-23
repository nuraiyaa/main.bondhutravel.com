<?php
include '../config/config.php';

$id = $_GET['id'];

$mysqli->query("DELETE FROM blogs WHERE id=$id");

header("Location: trip_blog.php");
?>