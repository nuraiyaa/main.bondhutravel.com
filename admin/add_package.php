<?php
session_start();
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit();
}
include '../config/config.php';

if(isset($_POST['submit'])){
    $title = $mysqli->real_escape_string($_POST['title']);
    $location = $mysqli->real_escape_string($_POST['location']);
    $price = floatval($_POST['price']);
    $duration = $mysqli->real_escape_string($_POST['duration']);
    $group_size = $mysqli->real_escape_string($_POST['group_size']);
    $arrival_on = $mysqli->real_escape_string($_POST['arrival_on']);
    $arrival_from = $mysqli->real_escape_string($_POST['arrival_from']);
    $transport = $mysqli->real_escape_string($_POST['transport']);
    $destination = $mysqli->real_escape_string($_POST['destination']);
    $accommodation = $mysqli->real_escape_string($_POST['accommodation']);
    $total_seats = intval($_POST['total_seats']);
    $description = $mysqli->real_escape_string($_POST['description']);
    $status = $mysqli->real_escape_string($_POST['status']);

    /* IMAGE */
    $image = '';

    if(!empty($_FILES['image']['name'])){
        $image = time().'_'.$_FILES['image']['name'];

        // Make sure packages dir exists
        if (!file_exists("../assets/images/packages")) {
            mkdir("../assets/images/packages", 0777, true);
        }

        move_uploaded_file(
            $_FILES['image']['tmp_name'],
            "../assets/images/packages/".$image
        );
    }

    $mysqli->query("
        INSERT INTO packages
        (
            title,
            location,
            price,
            duration,
            image,
            status,
            description,
            group_size,
            arrival_on,
            arrival_from,
            transport,
            destination,
            accommodation,
            total_seats
        )
        VALUES
        (
            '$title',
            '$location',
            '$price',
            '$duration',
            '$image',
            '$status',
            '$description',
            '$group_size',
            '$arrival_on',
            '$arrival_from',
            '$transport',
            '$destination',
            '$accommodation',
            '$total_seats'
        )
    ");

    header("Location: trip_package.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Package - Bondhu Travel</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* PAGE HEADER */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            color: var(--dark);
            letter-spacing: -0.5px;
        }

        .page-header p {
            margin: 5px 0 0 0;
            font-size: 14px;
            color: var(--slate-600);
            font-weight: 500;
        }

        /* FORM BOX */
        .form-box {
            background: #ffffff;
            border-radius: var(--radius-lg);
            padding: 35px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--slate-200);
            margin-bottom: 35px;
            box-sizing: border-box;
        }

        /* SECTION TITLE */
        .section-title {
            margin-bottom: 25px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--slate-100);
        }

        .section-title h3 {
            margin: 0;
            font-size: 17px;
            font-weight: 800;
            color: var(--dark);
        }

        /* GRID LAYOUT */
        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
            margin-bottom: 30px;
        }

        @media (max-width: 768px) {
            .grid {
                grid-template-columns: 1fr;
            }
        }

        /* INPUT GROUPS */
        .input-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .input-group label {
            font-size: 12px;
            font-weight: 700;
            color: var(--slate-700);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* INPUT CONTROLS */
        .input-control {
            width: 100%;
            border: 1px solid var(--slate-200);
            background: var(--slate-50);
            border-radius: var(--radius-md);
            padding: 12px 16px;
            outline: none;
            font-family: inherit;
            font-size: 14px;
            color: var(--slate-800);
            transition: all 0.25s ease;
            box-sizing: border-box;
        }

        .input-control:focus {
            border-color: var(--primary);
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        textarea.input-control {
            min-height: 150px;
            resize: vertical;
        }

        /* FULL SPAN */
        .full-width {
            grid-column: span 2;
        }

        @media (max-width: 768px) {
            .full-width {
                grid-column: span 1;
            }
        }

        /* FILE UPLOAD BOX */
        .file-upload-box {
            border: 2px dashed var(--slate-200);
            background: var(--slate-50);
            border-radius: var(--radius-md);
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.25s ease;
        }

        .file-upload-box:hover {
            border-color: var(--primary);
            background: var(--primary-light);
        }

        .file-upload-box input[type="file"] {
            display: block;
            width: 100%;
            outline: none;
            font-family: inherit;
            font-size: 13.5px;
            color: var(--slate-700);
        }

        /* BUTTONS AREA */
        .btn-area {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            border-top: 1px solid var(--slate-100);
            padding-top: 25px;
            flex-wrap: wrap;
        }

        .btn-cancel {
            background: var(--slate-100);
            color: var(--slate-700);
            border: 1px solid var(--slate-200);
            padding: 12px 24px;
            border-radius: var(--radius-md);
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-cancel:hover {
            background: var(--slate-200);
        }

        .btn-submit {
            border: none;
            background: linear-gradient(135deg, var(--primary), #1d4ed8);
            color: #ffffff;
            padding: 12px 28px;
            border-radius: var(--radius-md);
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.15);
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.25);
            background: linear-gradient(135deg, var(--primary-hover), #172554);
        }
    </style>
</head>
<body>

    <!-- SIDEBAR & HEADER -->
    <?php include 'sidebar.php'; ?>
    <?php include 'header.php'; ?>

    <div class="main">

        <!-- HEADER -->
        <div class="page-header">
            <div>
                <h2>Add Package</h2>
                <p>Create a new customized travel package for customers</p>
            </div>
        </div>

        <!-- FORM -->
        <div class="form-box">
            <form method="POST" enctype="multipart/form-data">
                
                <div class="section-title">
                    <h3>Basic Package Details</h3>
                </div>

                <div class="grid">
                    <!-- TITLE -->
                    <div class="input-group">
                        <label for="title">Package Title</label>
                        <input type="text" name="title" id="title" class="input-control" placeholder="e.g. Dreamy Saint Martin Escape" required>
                    </div>

                    <!-- LOCATION -->
                    <div class="input-group">
                        <label for="location">Location</label>
                        <input type="text" name="location" id="location" class="input-control" placeholder="e.g. Saint Martin, Cox's Bazar" required>
                    </div>

                    <!-- PRICE -->
                    <div class="input-group">
                        <label for="price">Price Per Person (Tk)</label>
                        <input type="number" step="0.01" name="price" id="price" class="input-control" placeholder="e.g. 6500" required>
                    </div>

                    <!-- DURATION -->
                    <div class="input-group">
                        <label for="duration">Duration</label>
                        <input type="text" name="duration" id="duration" class="input-control" placeholder="e.g. 3 Days 2 Nights" required>
                    </div>
                </div>

                <div class="section-title">
                    <h3>Accommodation & Transport Settings</h3>
                </div>

                <div class="grid">
                    <!-- GROUP SIZE -->
                    <div class="input-group">
                        <label for="group_size">Group Size</label>
                        <input type="text" name="group_size" id="group_size" class="input-control" placeholder="e.g. 10 - 15 Persons" required>
                    </div>

                    <!-- TOTAL SEATS -->
                    <div class="input-group">
                        <label for="total_seats">Total Seat Capacity</label>
                        <input type="number" name="total_seats" id="total_seats" class="input-control" placeholder="e.g. 25" required>
                    </div>

                    <!-- ARRIVAL ON -->
                    <div class="input-group">
                        <label for="arrival_on">Arrival On</label>
                        <input type="text" name="arrival_on" id="arrival_on" class="input-control" placeholder="e.g. Friday Morning" required>
                    </div>

                    <!-- ARRIVAL FROM -->
                    <div class="input-group">
                        <label for="arrival_from">Arrival From</label>
                        <input type="text" name="arrival_from" id="arrival_from" class="input-control" placeholder="e.g. Dhaka (Sayedabad / Gabtoli)" required>
                    </div>

                    <!-- TRANSPORT -->
                    <div class="input-group">
                        <label for="transport">Transport Mode</label>
                        <input type="text" name="transport" id="transport" class="input-control" placeholder="e.g. AC Bus & Cruise Ship" required>
                    </div>

                    <!-- DESTINATION -->
                    <div class="input-group">
                        <label for="destination">Destination</label>
                        <input type="text" name="destination" id="destination" class="input-control" placeholder="e.g. Saint Martin Island" required>
                    </div>

                    <!-- ACCOMMODATION -->
                    <div class="input-group">
                        <label for="accommodation">Accommodation</label>
                        <input type="text" name="accommodation" id="accommodation" class="input-control" placeholder="e.g. Blue Marine Resort (Couple Bed)" required>
                    </div>

                    <!-- STATUS -->
                    <div class="input-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="input-control" style="font-weight: 600;">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="section-title">
                    <h3>Media & Description</h3>
                </div>

                <div class="grid">
                    <!-- IMAGE -->
                    <div class="input-group full-width">
                        <label>Package Cover Image</label>
                        <div class="file-upload-box">
                            <input type="file" name="image" required>
                        </div>
                    </div>

                    <!-- DESCRIPTION -->
                    <div class="input-group full-width">
                        <label for="description">Package Description / Summary</label>
                        <textarea name="description" id="description" class="input-control" placeholder="Describe package itinerary, policies, details..." required></textarea>
                    </div>
                </div>

                <!-- ACTIONS -->
                <div class="btn-area">
                    <a href="trip_package.php" class="btn-cancel">Cancel</a>
                    <button type="submit" name="submit" class="btn-submit">
                        <i class="fa-solid fa-paper-plane"></i> Publish Package
                    </button>
                </div>

            </form>
        </div>

    </div>

</body>
</html>