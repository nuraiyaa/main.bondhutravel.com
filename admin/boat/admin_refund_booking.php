<?php
include "config.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
    $refund_amount = isset($_POST['refund_amount']) ? (float)$_POST['refund_amount'] : 0.0;
    $refund_method = trim($_POST['refund_method'] ?? '');
    $refund_note = trim($_POST['refund_note'] ?? '');
    
    // Ensure the booking exists and is currently Confirmed
    $stmt = $conn->prepare("SELECT status FROM boat_bookings WHERE id = ?");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    
    if(!$row){
        $_SESSION['booking_error'] = "Booking #$booking_id not found.";
        header("Location: bookings.php");
        exit;
    }
    
    if($row['status'] !== 'Confirmed'){
        $_SESSION['booking_error'] = "Only Confirmed bookings can be refunded.";
        header("Location: bookings.php");
        exit;
    }
    
    // Update booking status to Refunded and save refund details
    $stmt = $conn->prepare("UPDATE boat_bookings 
                            SET status = 'Refunded', 
                                refund_amount = ?, 
                                refund_method = ?, 
                                refund_note = ? 
                            WHERE id = ?");
    $stmt->bind_param("dssi", $refund_amount, $refund_method, $refund_note, $booking_id);
    
    if($stmt->execute()){
        $_SESSION['booking_success'] = "Booking #$booking_id successfully refunded!";
    } else {
        $_SESSION['booking_error'] = "Error updating booking refund: " . $conn->error;
    }
    
    $stmt->close();
}

header("Location: bookings.php");
exit;
?>
