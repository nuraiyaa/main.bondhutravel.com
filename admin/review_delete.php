<?php
include '../config/config.php';

$id = $_GET['id'];
$mysqli->query("DELETE FROM reviews WHERE id=$id");

header("Location: trip_review.php");