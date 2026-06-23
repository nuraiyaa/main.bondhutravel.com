<?php
include "config.php";

$from = $_GET['from'];
$to   = $_GET['to'];

header('Content-Type: text/csv');
header('Content-Disposition: attachment;filename=report.csv');

$output = fopen("php://output", "w");

fputcsv($output, ['Name','Phone','Total','Status','Date']);

$res = $conn->query("
SELECT * FROM boat_bookings
WHERE DATE(created_at) BETWEEN '$from' AND '$to'
");

while($row = $res->fetch_assoc()){
    fputcsv($output, [
        $row['name'],
        $row['phone'],
        $row['total'],
        $row['status'],
        $row['created_at']
    ]);
}

fclose($output);