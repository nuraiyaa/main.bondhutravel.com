<?php
session_start();
include '../config/config.php';

/* ENSURE COLUMNS EXIST */
$mysqli->query("ALTER TABLE `trips` ADD COLUMN IF NOT EXISTS `bus_seat_plan` VARCHAR(50) DEFAULT 'standard_2x2'");
$mysqli->query("ALTER TABLE `trips` ADD COLUMN IF NOT EXISTS `couple_price` DECIMAL(10,2) DEFAULT 0");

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

    /* IMAGE */
    $image = time().'_'.$_FILES['image']['name'];

    move_uploaded_file(
        $_FILES['image']['tmp_name'],
        "../assets/images/trip/".$image
    );

    $mysqli->query("
        INSERT INTO trips
        (
            title,
            image,
            trip_date,
            duration,
            total_seats,
            bus_seat_plan,
            location,
            price,
            couple_price,
            group_size,
            transport,
            arrival_from,
            accommodation,
            itinerary,
            cost_include,
            cost_exclude,
            payment_method,
            description
        )

        VALUES
        (
            '$title',
            '$image',
            '$trip_date',
            '$duration',
            '$total_seats',
            '$bus_seat_plan',
            '$location',
            '$price',
            '$couple_price',
            '$group_size',
            '$transport',
            '$arrival',
            '$accommodation',
            '$itinerary',
            '$include',
            '$exclude',
            '$payment',
            '$description'
        )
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

<title>Add Trip</title>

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

/* PAGE HEADER */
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
    color:#64748b;
    margin-top:6px;
    font-size:14px;
}

/* FORM BOX */
.form-box{
    background:#fff;
    padding:30px;
    border-radius:24px;
    box-shadow:0 15px 35px rgba(0,0,0,.05);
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

/* INPUTS */
input,
textarea,
select{
    width:100%;
    border:1px solid #e2e8f0;
    background:#f8fafc;
    border-radius:14px;
    padding:14px 16px;
    outline:none;
    font-size:15px;
    transition:.25s;
}

input:focus,
textarea:focus{
    border-color:#2563eb;
    background:#fff;
    box-shadow:0 0 0 4px rgba(37,99,235,.1);
}

/* TEXTAREA */
.full{
    grid-column:span 2;
}

textarea{
    resize:vertical;
    min-height:130px;
}

/* FILE */
.file-upload{
    position:relative;
}

.file-upload input{
    padding:12px;
    background:#fff;
}

/* BUTTON */
.btn-box{
    margin-top:30px;
    display:flex;
    justify-content:flex-end;
}

button{
    border:none;
    background:linear-gradient(135deg,#2563eb,#0ea5e9);
    color:#fff;
    padding:14px 28px;
    border-radius:14px;
    font-size:15px;
    font-weight:600;
    cursor:pointer;
    transition:.3s ease;
    box-shadow:0 12px 25px rgba(37,99,235,.25);

    display:flex;
    align-items:center;
    gap:10px;
}

button:hover{
    transform:translateY(-2px);
}

/* SECTION TITLE */
.section-title{
    margin-bottom:20px;
    padding-bottom:15px;
    border-bottom:1px solid #f1f5f9;
}

.section-title h3{
    font-size:20px;
    color:#0f172a;
}

/* ICON INSIDE */
.input-icon{
    position:relative;
}

.input-icon i{
    position:absolute;
    top:50%;
    left:15px;
    transform:translateY(-50%);
    color:#94a3b8;
}

.input-icon input{
    padding-left:45px;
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

    .form-box{
        padding:20px;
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
            <h2>Add New Trip</h2>
            <p>Create and publish a new travel package</p>
        </div>

    </div>

    <!-- FORM -->
    <div class="form-box">

        <div class="section-title">
            <h3>Trip Information</h3>
        </div>

        <form method="POST" enctype="multipart/form-data">

            <div class="grid">

                <!-- TITLE -->
                <div class="input-group">
                    <label>Trip Title</label>

                    <div class="input-icon">
                        <i class="fa-solid fa-route"></i>

                        <input
                        type="text"
                        name="title"
                        placeholder="Enter trip title"
                        required>
                    </div>
                </div>

                <!-- DATE -->
                <div class="input-group">
                    <label>Trip Date</label>

                    <input
                    type="date"
                    name="trip_date"
                    required>
                </div>

                <!-- DURATION -->
                <div class="input-group">
                    <label>Duration</label>

                    <input
                    type="text"
                    name="duration"
                    placeholder="Example: 3 Days">
                </div>

                <!-- SEATS -->
                <div class="input-group">
                    <label>Total Seats (Customizable)</label>

                    <input
                    type="number"
                    name="total_seats"
                    id="total_seats_input"
                    placeholder="e.g. 41"
                    value="41"
                    required>
                </div>

                <!-- BUS TYPE / SEAT PLAN -->
                <div class="input-group">
                    <label>Bus Type / 3D Seat Layout</label>

                    <select name="bus_seat_plan" id="bus_seat_plan" onchange="updateTotalSeatsFromBusType()" required>
                        <option value="economy" data-seats="41">Economy (41 Seats)</option>
                        <option value="business" data-seats="31">Business (31 Seats)</option>
                        <option value="sleeper" data-seats="36">Sleeper (36 Seats)</option>
                        <option value="ac" data-seats="41">AC (41 Seats)</option>
                        <option value="non_ac" data-seats="41">Non-AC (41 Seats)</option>
                        <option value="others" data-seats="">Others (Custom Layout)</option>
                    </select>
                </div>

                <!-- LOCATION -->
                <div class="input-group">
                    <label>Location</label>

                    <input
                    type="text"
                    name="location"
                    placeholder="Trip destination">
                </div>

                <!-- PRICE -->
                <div class="input-group">
                    <label>Standard Price (Per Person) (৳)</label>

                    <div class="input-icon">
                        <i class="fa-solid fa-bangladeshi-taka-sign"></i>

                        <input
                        type="number"
                        step="0.01"
                        name="price"
                        placeholder="e.g. 5000"
                        required>
                    </div>
                </div>

                <!-- COUPLE PRICE -->
                <div class="input-group">
                    <label>Couple Package Price (৳)</label>

                    <div class="input-icon">
                        <i class="fa-solid fa-heart" style="color: #ef4444;"></i>

                        <input
                        type="number"
                        step="0.01"
                        name="couple_price"
                        placeholder="e.g. 9500 (Optional)">
                    </div>
                </div>

                <!-- GROUP -->
                <div class="input-group">
                    <label>Group Size</label>

                    <input
                    type="text"
                    name="group_size"
                    placeholder="12 Members">
                </div>

                <!-- TRANSPORT -->
                <div class="input-group">
                    <label>Transport</label>

                    <input
                    type="text"
                    name="transport"
                    placeholder="Bus / Jeep / Boat">
                </div>

                <!-- ARRIVAL -->
                <div class="input-group">
                    <label>Arrival From</label>

                    <input
                    type="text"
                    name="arrival_from"
                    placeholder="Dhaka / Chittagong">
                </div>

                <!-- HOTEL -->
                <div class="input-group">
                    <label>Accommodation</label>

                    <input
                    type="text"
                    name="accommodation"
                    placeholder="Hotel / Resort">
                </div>

                <!-- IMAGE -->
                <div class="input-group full">

                    <label>Trip Cover Image</label>

                    <div class="file-upload">
                        <input
                        type="file"
                        name="image"
                        required>
                    </div>

                </div>

                <!-- ITINERARY -->
                <div class="input-group full">
                    <label>Trip Itinerary</label>

                    <textarea
                    name="itinerary"
                    placeholder="Write detailed itinerary..."></textarea>
                </div>

                <!-- INCLUDE -->
                <div class="input-group full">
                    <label>Cost Includes</label>

                    <textarea
                    name="cost_include"
                    placeholder="What's included in the package?"></textarea>
                </div>

                <!-- EXCLUDE -->
                <div class="input-group full">
                    <label>Cost Excludes</label>

                    <textarea
                    name="cost_exclude"
                    placeholder="What's excluded from the package?"></textarea>
                </div>

                <!-- PAYMENT -->
                <div class="input-group full">
                    <label>Payment Method</label>

                    <textarea
                    name="payment_method"
                    placeholder="Bkash / Nagad / Bank"></textarea>
                </div>

                <!-- DESCRIPTION -->
                <div class="input-group full">
                    <label>Trip Description</label>

                    <textarea
                    name="description"
                    placeholder="Write trip description..."></textarea>
                </div>

            </div>

            <!-- BUTTON -->
            <div class="btn-box">

                <button type="submit" name="submit">

                    <i class="fa-solid fa-paper-plane"></i>

                    Publish Trip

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