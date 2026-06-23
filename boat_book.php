<?php
include 'config/config.php';

$id = $_GET['id'];

$result = $mysqli->query("SELECT * FROM boat_packages WHERE id=$id");
$boat = $result->fetch_assoc();

if(isset($_POST['submit'])){

    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $persons = $_POST['persons'];
    $checkin = $_POST['checkin'];

/* total seats */
$total = $boat['available_seats'];

/* already booked */
/* already booked */
$bookedQuery = $mysqli->query("
    SELECT COUNT(*) as totalBooked 
    FROM boat_booking 
    WHERE boat_id=$id AND checkin='$checkin'
");

$booked = $bookedQuery->fetch_assoc()['totalBooked'] ?? 0;

/* remaining */
$remaining = $total - $booked;

/* check */
if($remaining >= 1){
        // SAVE BOOKING
        $mysqli->query("
    INSERT INTO boat_booking (boat_id,name,phone,persons,checkin)
VALUES ('$id','$name','$phone','$persons','$checkin')
");

        // 🔥 UPDATE SEATS
        

        echo "<script>
    alert('Booking Successful');
    window.parent.location.reload();
</script>";

    }else{
        echo "<script>alert('Not enough seats');</script>";
    }
}
?>

<!DOCTYPE html>
<html>
<?php include 'head.php'; ?>
<body>



<div class="booking-container">

    <div class="booking-card">

        <h2>Book <?= $boat['name'] ?></h2>

        <form method="POST" id="bookingForm">

            <!-- NAME -->
            <input type="text" name="name" placeholder="Your Name" required>

            <!-- PHONE -->
            <input type="text" name="phone" placeholder="Phone Number" required>

            <!-- PERSON -->
            <label>Guests</label>
            <input type="number" name="persons" id="persons" value="2" min="1" required>

            <!-- DATE -->
            <label>Check-in Date</label>
            <input type="date" name="checkin" id="checkin" required>

            <!-- PRICE DISPLAY -->
            <div class="price-box">
                <span>Total Price</span>
                <h3 id="totalPrice">৳<?= $boat['price'] ?></h3>
            </div>

            <!-- BUTTON -->
            <button name="submit">Confirm Booking</button>

        </form>

    </div>

</div>


</body>
</html>

<style>
body{
    background:linear-gradient(135deg,#05080f,#0b1c2d);
    color:#fff;
}

/* CONTAINER */
.booking-container{
    display:flex;
    justify-content:center;
    align-items:center;
    padding:60px 20px;
}

/* CARD */
.booking-card{
    width:100%;
    max-width:420px;

    padding:30px;
    border-radius:22px;

    background:rgba(255,255,255,0.05);
    backdrop-filter:blur(25px);

    border:1px solid rgba(255,255,255,0.1);

    box-shadow:
        0 30px 80px rgba(0,0,0,0.7),
        inset 0 1px 1px rgba(255,255,255,0.1);
}

/* TITLE */
.booking-card h2{
    margin-bottom:20px;

    background:linear-gradient(90deg,#00c6ff,#00ffe0);
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;
}

/* INPUT */
form input{
    width:100%;
    margin-bottom:12px;
    padding:12px;

    border-radius:12px;
    border:none;

    background:rgba(255,255,255,0.08);
    color:#fff;
}

/* LABEL */
label{
    font-size:13px;
    opacity:0.7;
}

/* PRICE BOX */
.price-box{
    margin:15px 0;
    padding:15px;

    border-radius:14px;

    background:rgba(0,150,255,0.1);

    text-align:center;
}

.price-box span{
    font-size:12px;
    opacity:0.7;
}

.price-box h3{
    margin:5px 0 0;
    font-size:24px;

    background:linear-gradient(90deg,#00c6ff,#00ffe0);
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;
}

/* BUTTON */
button{
    width:100%;
    padding:14px;

    border:none;
    border-radius:14px;

    background:linear-gradient(135deg,#00c6ff,#0072ff);
    color:#fff;

    font-weight:600;
    cursor:pointer;
}

button:hover{
    transform:translateY(-2px);
    box-shadow:0 10px 25px rgba(0,150,255,0.6);
}
</style>
<script>
// 🔥 AUTO DATE (today)
let today = new Date().toISOString().split("T")[0];
document.getElementById("checkin").value = today;
</script>
