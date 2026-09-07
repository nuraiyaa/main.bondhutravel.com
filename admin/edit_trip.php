<?php
session_start();
include '../config/config.php';

/* ENSURE COLUMNS EXIST */
$mysqli->query("ALTER TABLE `trips` ADD COLUMN IF NOT EXISTS `bus_seat_plan` VARCHAR(50) DEFAULT 'standard_2x2'");
$mysqli->query("ALTER TABLE `trips` ADD COLUMN IF NOT EXISTS `couple_price` DECIMAL(10,2) DEFAULT 0");

$id = intval($_GET['id'] ?? 0);

/* LOAD TRIP */
$result = $mysqli->query("SELECT * FROM trips WHERE id=$id");
$trip = $result->fetch_assoc();

if(!$trip){
    echo "<h2 style='padding:50px'>Trip not found</h2>";
    exit;
}

/* UPDATE */
if(isset($_POST['submit'])){

    $title = $_POST['title'];
    $trip_date = $_POST['trip_date'];
    $duration = $_POST['duration'];
    $total_seats = $_POST['total_seats'];
    $bus_seat_plan = $_POST['bus_seat_plan'] ?? 'standard_2x2';
    $location = $_POST['location'];
    $price = floatval($_POST['price'] ?? 0);
    $couple_price = floatval($_POST['couple_price'] ?? 0);
    $group_size = $_POST['group_size'];
    $transport = $_POST['transport'];
    $arrival = $_POST['arrival_from'];
    $accommodation = $_POST['accommodation'];
    $itinerary = $_POST['itinerary'];
    $include = $_POST['cost_include'];
    $exclude = $_POST['cost_exclude'];
    $payment = $_POST['payment_method'];
    $description = $_POST['description'];

    /* IMAGE UPDATE */
    if(!empty($_FILES['image']['name'])){

        $image = time().'_'.$_FILES['image']['name'];

        move_uploaded_file(
            $_FILES['image']['tmp_name'],
            "../assets/images/trip/".$image
        );

        /* DELETE OLD IMAGE */
        if(
            !empty($trip['image']) &&
            file_exists("../assets/images/trip/".$trip['image'])
        ){
            unlink("../assets/images/trip/".$trip['image']);
        }

        $imageQuery = ", image='$image'";

    }else{
        $imageQuery = "";
    }

    /* UPDATE QUERY */
    $mysqli->query("
        UPDATE trips SET

        title='$title',
        trip_date='$trip_date',
        duration='$duration',
        total_seats='$total_seats',
        bus_seat_plan='$bus_seat_plan',
        location='$location',
        price='$price',
        couple_price='$couple_price',
        group_size='$group_size',
        transport='$transport',
        arrival_from='$arrival',
        accommodation='$accommodation',
        itinerary='$itinerary',
        cost_include='$include',
        cost_exclude='$exclude',
        payment_method='$payment',
        description='$description'

        $imageQuery

        WHERE id=$id
    ");

    header("Location: trips.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Trip</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    background:#f1f5f9;
    font-family:'Segoe UI',sans-serif;
    overflow-x:hidden;
}

/* MAIN */
.main{
    margin-left:240px;
    padding:25px;
}

/* HEADER */
.page-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
    flex-wrap:wrap;
    gap:15px;
}

.page-header h2{
    font-size:30px;
    font-weight:700;
    color:#0f172a;
}

.page-header p{
    margin-top:6px;
    color:#64748b;
    font-size:14px;
}

/* FORM BOX */
.form-box{
    background:#fff;
    padding:30px;
    border-radius:24px;
    box-shadow:0 15px 35px rgba(0,0,0,.05);
}

/* TOP PREVIEW */
.trip-preview{
    display:flex;
    gap:20px;
    align-items:center;
    margin-bottom:30px;
    padding-bottom:25px;
    border-bottom:1px solid #eef2f7;
    flex-wrap:wrap;
}

.trip-preview img{
    width:180px;
    height:120px;
    object-fit:cover;
    border-radius:18px;
    box-shadow:0 10px 25px rgba(0,0,0,.08);
}

.preview-content h3{
    font-size:24px;
    color:#0f172a;
    margin-bottom:8px;
}

.preview-content p{
    color:#64748b;
    margin-bottom:5px;
    font-size:14px;
}

/* GRID */
.grid{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:22px;
}

/* INPUT GROUP */
.input-group{
    display:flex;
    flex-direction:column;
    gap:10px;
}

.input-group label{
    font-size:14px;
    font-weight:600;
    color:#334155;
}

/* INPUT */
input,
textarea{
    width:100%;
    padding:14px 16px;
    border-radius:14px;
    border:1px solid #e2e8f0;
    background:#f8fafc;
    outline:none;
    font-size:15px;
    transition:.25s;
}

input:focus,
textarea:focus{
    border-color:#2563eb;
    background:#fff;
    box-shadow:0 0 0 4px rgba(37,99,235,.08);
}

/* TEXTAREA */
textarea{
    resize:vertical;
    min-height:140px;
}

/* FULL */
.full{
    grid-column:span 2;
}

/* FILE */
.file-box{
    background:#fff;
    padding:12px;
    border:2px dashed #dbeafe;
    border-radius:16px;
}

/* BUTTONS */
.btn-area{
    display:flex;
    justify-content:flex-end;
    gap:15px;
    margin-top:30px;
    flex-wrap:wrap;
}

/* BACK BTN */
.back-btn{
    padding:14px 22px;
    border-radius:14px;
    background:#e2e8f0;
    color:#334155;
    text-decoration:none;
    font-weight:600;
}

/* UPDATE BTN */
.update-btn{
    border:none;
    background:linear-gradient(135deg,#2563eb,#0ea5e9);
    color:#fff;
    padding:14px 28px;
    border-radius:14px;
    font-size:15px;
    font-weight:600;
    cursor:pointer;
    transition:.3s ease;

    display:flex;
    align-items:center;
    gap:10px;

    box-shadow:0 12px 25px rgba(37,99,235,.25);
}

.update-btn:hover{
    transform:translateY(-2px);
}

/* SECTION */
.section-title{
    margin-bottom:20px;
    padding-bottom:15px;
    border-bottom:1px solid #eef2f7;
}

.section-title h3{
    font-size:20px;
    color:#0f172a;
}

/* MOBILE */
@media(max-width:900px){

    .main{
        margin-left:0;
        padding:15px;
    }

    .grid{
        grid-template-columns:1fr;
    }

    .full{
        grid-column:span 1;
    }

    .trip-preview{
        flex-direction:column;
        align-items:flex-start;
    }

    .trip-preview img{
        width:100%;
        height:220px;
    }

}
</style>

</head>

<body>

<?php include 'sidebar.php'; ?>
<?php include 'header.php'; ?>

<div class="main">

    <!-- HEADER -->
    <div class="page-header">

        <div>
            <h2>Edit Trip</h2>
            <p>Update trip information and package details</p>
        </div>

    </div>

    <!-- FORM -->
    <div class="form-box">

        <!-- PREVIEW -->
        <div class="trip-preview">

            <img
            src="../assets/images/trip/<?= $trip['image'] ?>"
            onerror="this.src='../assets/images/default.jpg'">

            <div class="preview-content">

                <h3><?= $trip['title'] ?></h3>

                <p>
                    📍 <?= $trip['location'] ?>
                </p>

                <p>
                    🗓 <?= date("d M Y", strtotime($trip['trip_date'])) ?>
                </p>

                <p>
                    💰 ৳<?= number_format($trip['price']) ?>
                </p>

            </div>

        </div>

        <!-- TITLE -->
        <div class="section-title">
            <h3>Trip Information</h3>
        </div>

        <form method="POST" enctype="multipart/form-data">

            <div class="grid">

                <!-- TITLE -->
                <div class="input-group">
                    <label>Trip Title</label>

                    <input
                    type="text"
                    name="title"
                    value="<?= htmlspecialchars($trip['title']) ?>"
                    required>
                </div>

                <!-- DATE -->
                <div class="input-group">
                    <label>Trip Date</label>

                    <input
                    type="date"
                    name="trip_date"
                    value="<?= $trip['trip_date'] ?>">
                </div>

                <!-- DURATION -->
                <div class="input-group">
                    <label>Duration</label>

                    <input
                    type="text"
                    name="duration"
                    value="<?= $trip['duration'] ?>">
                </div>

                <!-- SEATS -->
                <div class="input-group">
                    <label>Total Seats (Customizable)</label>

                    <input
                    type="number"
                    name="total_seats"
                    id="total_seats_input"
                    value="<?= $trip['total_seats'] ?>">
                </div>

                <!-- BUS TYPE / SEAT PLAN -->
                <div class="input-group">
                    <label>Bus Type / 3D Seat Layout</label>

                    <select name="bus_seat_plan" id="bus_seat_plan" onchange="updateTotalSeatsFromBusType()" required>
                        <option value="economy" data-seats="41" <?= ($trip['bus_seat_plan'] ?? '') == 'economy' || ($trip['bus_seat_plan'] ?? '') == 'standard_2x2' ? 'selected' : '' ?>>Economy (41 Seats)</option>
                        <option value="business" data-seats="31" <?= ($trip['bus_seat_plan'] ?? '') == 'business' || ($trip['bus_seat_plan'] ?? '') == 'executive_2x1' ? 'selected' : '' ?>>Business (31 Seats)</option>
                        <option value="sleeper" data-seats="36" <?= ($trip['bus_seat_plan'] ?? '') == 'sleeper' || ($trip['bus_seat_plan'] ?? '') == 'sleeper_2x2' ? 'selected' : '' ?>>Sleeper (36 Seats)</option>
                        <option value="ac" data-seats="41" <?= ($trip['bus_seat_plan'] ?? '') == 'ac' ? 'selected' : '' ?>>AC (41 Seats)</option>
                        <option value="non_ac" data-seats="41" <?= ($trip['bus_seat_plan'] ?? '') == 'non_ac' ? 'selected' : '' ?>>Non-AC (41 Seats)</option>
                        <option value="others" data-seats="" <?= ($trip['bus_seat_plan'] ?? '') == 'others' ? 'selected' : '' ?>>Others (Custom Layout)</option>
                    </select>
                </div>

                <!-- LOCATION -->
                <div class="input-group">
                    <label>Location</label>

                    <input
                    type="text"
                    name="location"
                    value="<?= $trip['location'] ?>">
                </div>

                <!-- PRICE -->
                <div class="input-group">
                    <label>Standard Price (Per Person) (৳)</label>

                    <input
                    type="number"
                    step="0.01"
                    name="price"
                    value="<?= htmlspecialchars($trip['price']) ?>"
                    required>
                </div>

                <!-- COUPLE PRICE -->
                <div class="input-group">
                    <label>Couple Package Price (৳)</label>

                    <input
                    type="number"
                    step="0.01"
                    name="couple_price"
                    placeholder="e.g. 9500 (Optional)"
                    value="<?= htmlspecialchars($trip['couple_price'] ?? 0) ?>">
                </div>

                <!-- GROUP -->
                <div class="input-group">
                    <label>Group Size</label>

                    <input
                    type="text"
                    name="group_size"
                    value="<?= $trip['group_size'] ?>">
                </div>

                <!-- TRANSPORT -->
                <div class="input-group">
                    <label>Transport</label>

                    <input
                    type="text"
                    name="transport"
                    value="<?= $trip['transport'] ?>">
                </div>

                <!-- ARRIVAL -->
                <div class="input-group">
                    <label>Arrival From</label>

                    <input
                    type="text"
                    name="arrival_from"
                    value="<?= $trip['arrival_from'] ?>">
                </div>

                <!-- HOTEL -->
                <div class="input-group">
                    <label>Accommodation</label>

                    <input
                    type="text"
                    name="accommodation"
                    value="<?= $trip['accommodation'] ?>">
                </div>

                <!-- IMAGE -->
                <div class="input-group full">

                    <label>Change Trip Image</label>

                    <div class="file-box">

                        <input
                        type="file"
                        name="image">

                    </div>

                </div>

                <!-- ITINERARY -->
                <div class="input-group full">

                    <label>Trip Itinerary</label>

                    <textarea
                    name="itinerary"><?= htmlspecialchars($trip['itinerary']) ?></textarea>

                </div>

                <!-- INCLUDE -->
                <div class="input-group full">

                    <label>Cost Includes</label>

                    <textarea
                    name="cost_include"><?= htmlspecialchars($trip['cost_include']) ?></textarea>

                </div>

                <!-- EXCLUDE -->
                <div class="input-group full">

                    <label>Cost Excludes</label>

                    <textarea
                    name="cost_exclude"><?= htmlspecialchars($trip['cost_exclude']) ?></textarea>

                </div>

                <!-- PAYMENT -->
                <div class="input-group full">

                    <label>Payment Method</label>

                    <textarea
                    name="payment_method"><?= htmlspecialchars($trip['payment_method']) ?></textarea>

                </div>

                <!-- DESCRIPTION -->
                <div class="input-group full">

                    <label>Trip Description</label>

                    <textarea
                    name="description"><?= htmlspecialchars($trip['description']) ?></textarea>

                </div>

            </div>

            <!-- BUTTON -->
            <div class="btn-area">

                <a href="trips.php" class="back-btn">
                    ← Back
                </a>

                <button type="submit" name="submit" class="update-btn">

                    <i class="fa-solid fa-floppy-disk"></i>

                    Update Trip

                </button>

            </div>

        </form>

    </div>

</div>

    <script>
        function updateTotalSeatsFromBusType() {
            const select = document.getElementById('bus_seat_plan');
            const selectedOption = select.options[select.selectedIndex];
            const defaultSeats = selectedOption.getAttribute('data-seats');
            const totalSeatsInput = document.getElementById('total_seats_input');
            
            if (defaultSeats && totalSeatsInput) {
                totalSeatsInput.value = defaultSeats;
            } else if (selectedOption.value === 'others' && totalSeatsInput) {
                totalSeatsInput.focus();
            }
        }
    </script>
</body>
</html>