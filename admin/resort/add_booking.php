<?php
include 'config.php';

if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

$success_msg = "";
$error_msg = "";

// Fetch rooms for checkbox selection
$rooms_res = $conn->query("SELECT id, name, price FROM rooms WHERE status = 1 ORDER BY name ASC");
$active_rooms = [];
if ($rooms_res) {
    while ($r = $rooms_res->fetch_assoc()) {
        $active_rooms[] = $r;
    }
}

if (isset($_POST['create_booking'])) {
    $name = $conn->real_escape_string($_POST['name'] ?? '');
    $phone = $conn->real_escape_string($_POST['phone'] ?? '');
    $guests = (int)($_POST['guests'] ?? 1);
    $checkin = $conn->real_escape_string($_POST['checkin'] ?? '');
    $checkout = $conn->real_escape_string($_POST['checkout'] ?? '');
    
    $status = $conn->real_escape_string($_POST['status'] ?? 'pending');
    $subtotal = (float)($_POST['subtotal'] ?? 0);
    $resort_discount = (float)($_POST['resort_discount'] ?? 0);
    $coupon_code = $conn->real_escape_string($_POST['coupon_code'] ?? '');
    $coupon_discount = (float)($_POST['coupon_discount'] ?? 0);
    $tax_amount = (float)($_POST['tax_amount'] ?? 0);
    $total = (float)($_POST['total'] ?? 0);
    $advance = (float)($_POST['advance'] ?? 0);
    $due = (float)($_POST['due'] ?? 0);
    $discount = (float)($_POST['discount'] ?? 0); // extra discount if any
    $payment_method = $conn->real_escape_string($_POST['payment_method'] ?? '');
    $note = $conn->real_escape_string($_POST['note'] ?? '');
    
    $room_ids = $_POST['rooms'] ?? []; // array of room IDs
    
    if (empty($name) || empty($phone) || empty($checkin) || empty($checkout) || empty($room_ids)) {
        $error_msg = "Please fill in all required fields (Name, Phone, Dates, and select at least one Room).";
    } else {
        $booking_id_val = "";
        
        $confirmed_by = "NULL";
        if ($status === 'confirmed') {
            $admin_email = $_SESSION['admin_email'] ?? 'Admin';
            $confirmed_by = "'$admin_email'";
        }
        
        $sql = "INSERT INTO resort_booking
        (booking_id, name, phone, guests, checkin, checkout, subtotal, resort_discount, coupon_code, coupon_discount, tax_amount, total, status, advance, due, discount, payment_method, note, confirmed_by)
        VALUES
        ('$booking_id_val', '$name', '$phone', '$guests', '$checkin', '$checkout', '$subtotal', '$resort_discount', '$coupon_code', '$coupon_discount', '$tax_amount', '$total', '$status', '$advance', '$due', '$discount', '$payment_method', '$note', $confirmed_by)";
        
        if ($conn->query($sql)) {
            $new_booking_id = $conn->insert_id;
            
            // Insert rooms
            foreach ($room_ids as $r_id) {
                $r_id = (int)$r_id;
                $conn->query("INSERT INTO resort_booking_rooms (booking_id, room_id) VALUES ('$new_booking_id', '$r_id')");
            }
            
            // SMS Integration
            if ($status === 'confirmed') {
                $phone_processed = preg_replace('/[^0-9]/', '', $phone);
                if(substr($phone_processed, 0, 2) != '88'){
                    $phone_processed = '88'.$phone_processed;
                }
                
                $discount_msg = "";
                $total_disc = $resort_discount + $coupon_discount + $discount;
                if ($total_disc > 0) {
                    $discount_msg = "\nDiscount: $total_disc Tk";
                }
                
                $message = "Dear $name,

Your resort booking is confirmed by Bondhu Travel.

Total: $total Tk
Advance: $advance Tk$discount_msg
Due: $due Tk

Bondhu Travel";

                $api_key = "4z7S4EpRSCfhzRCZaVht";
                $senderid = "Bondhu";
                $url = "http://bulksmsbd.net/api/smsapi";
                
                $postData = [
                    'api_key' => $api_key,
                    'type' => 'text',
                    'number' => $phone_processed,
                    'senderid' => $senderid,
                    'message' => $message
                ];
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                $sms_res = curl_exec($ch);
                curl_close($ch);
            }
            
            header("Location: bookings.php?success=1");
            exit();
        } else {
            $error_msg = "Database Error: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Add Booking - Bondhu Travel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .form-container {
            display: grid;
            grid-template-columns: 1.8fr 1.2fr;
            gap: 30px;
            margin-top: 25px;
        }
        @media(max-width: 991px) {
            .form-container {
                grid-template-columns: 1fr;
            }
        }
        .form-card {
            background: #fff;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.02);
            border: 1px solid var(--slate-200);
            margin-bottom: 25px;
        }
        .form-card h2 {
            font-size: 20px;
            font-weight: 800;
            color: var(--dark);
            margin-top: 0;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--slate-100);
            padding-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .form-card h2 i {
            color: var(--primary);
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media(max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--slate-600);
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            height: 48px;
            border: 1px solid var(--slate-200);
            border-radius: 12px;
            padding: 0 16px;
            outline: none;
            font-size: 14px;
            color: var(--slate-800);
            background: var(--slate-50);
            transition: all 0.2s ease;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--primary);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        .form-group textarea {
            height: auto !important;
            padding: 12px 16px !important;
        }
        .room-checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            padding: 14px;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .room-checkbox-label:hover {
            border-color: var(--slate-300);
        }
        .room-checkbox-label input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: var(--primary);
        }
        .rooms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 15px;
            margin-top: 10px;
        }
        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            padding: 16px 20px;
            border-radius: 12px;
            font-weight: 600;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-submit {
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 12px;
            height: 52px;
            width: 100%;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(37,99,235,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .btn-submit:hover {
            background: var(--primary-hover);
            box-shadow: 0 6px 15px rgba(37,99,235,0.3);
        }
        .night-badge {
            background: var(--primary);
            color: #fff;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            display: inline-block;
            margin-left: 10px;
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>
<?php include 'header.php'; ?>

<div class="main">
    <div class="page">
        
        <div class="page-top">
            <div class="page-title">
                <h1>Create New Booking</h1>
                <p>Add resort reservations directly on behalf of customers</p>
            </div>
            <div>
                <a href="bookings.php" class="btn btn-invoice" style="font-size: 14px; padding: 12px 20px; border-radius: 10px;">
                    <i class="fa-solid fa-arrow-left"></i> Back to Bookings
                </a>
            </div>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div class="alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error_msg) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" id="bookingForm">
            <div class="form-container">
                
                <!-- LEFT COLUMN -->
                <div>
                    
                    <!-- Guest Details Card -->
                    <div class="form-card">
                        <h2><i class="fa-solid fa-user"></i> Guest Information</h2>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Full Name *</label>
                                <input type="text" name="name" id="name" placeholder="Enter guest's full name" required>
                            </div>
                            <div class="form-group">
                                <label for="phone">Phone Number *</label>
                                <input type="text" name="phone" id="phone" placeholder="Enter guest's phone number" required>
                            </div>
                        </div>
                        
                        <div class="form-group" style="width: 50%; padding-right: 10px;">
                            <label for="guests">Total Guests *</label>
                            <input type="number" name="guests" id="guests" value="1" min="1" required>
                        </div>
                    </div>
                    
                    <!-- Booking Dates & Rooms Card -->
                    <div class="form-card">
                        <h2>
                            <i class="fa-solid fa-calendar-days"></i> Dates & Rooms
                            <span class="night-badge" id="nights-display">0 Nights</span>
                        </h2>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="checkin">Check-in Date *</label>
                                <input type="text" name="checkin" id="checkin" placeholder="Select check-in date" required>
                            </div>
                            <div class="form-group">
                                <label for="checkout">Check-out Date *</label>
                                <input type="text" name="checkout" id="checkout" placeholder="Select check-out date" required>
                            </div>
                        </div>
                        
                        <div class="form-group" style="margin-top: 10px;">
                            <label>Select Rooms / Cottages *</label>
                            <?php if (count($active_rooms) > 0): ?>
                                <div class="rooms-grid">
                                    <?php foreach ($active_rooms as $room): ?>
                                        <label class="room-checkbox-label" id="room_label_<?= $room['id'] ?>">
                                            <input type="checkbox" name="rooms[]" value="<?= $room['id'] ?>" class="room-cb" data-price="<?= $room['price'] ?>">
                                            <div>
                                                <div style="font-weight: 700; font-size: 13px; color: var(--dark);"><?= htmlspecialchars($room['name']) ?></div>
                                                <div style="font-size: 11px; color: var(--primary); font-weight: 700;">৳<?= number_format($room['price']) ?> / night</div>
                                            </div>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p style="color: var(--danger); font-weight: 700; margin-top: 10px;">No active rooms found in the database. Please add rooms first.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                </div>
                
                <!-- RIGHT COLUMN -->
                <div>
                    
                    <!-- Pricing & Status Card -->
                    <div class="form-card">
                        <h2><i class="fa-solid fa-file-invoice-dollar"></i> Booking Status & Pricing</h2>
                        
                        <div class="form-group">
                            <label for="status">Booking Status</label>
                            <select name="status" id="status" style="font-weight: 700;">
                                <option value="pending">Pending</option>
                                <option value="confirmed" selected>Confirmed</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="subtotal">Subtotal (৳)</label>
                            <input type="number" name="subtotal" id="subtotal" value="0" step="0.01">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="resort_discount">Resort Discount (৳)</label>
                                <input type="number" name="resort_discount" id="resort_discount" value="0" step="0.01">
                            </div>
                            <div class="form-group">
                                <label for="coupon_discount">Coupon Discount (৳)</label>
                                <input type="number" name="coupon_discount" id="coupon_discount" value="0" step="0.01">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="coupon_code">Coupon Code</label>
                                <input type="text" name="coupon_code" id="coupon_code" placeholder="Optional">
                            </div>
                            <div class="form-group">
                                <label for="tax_amount">Tax Amount (৳)</label>
                                <input type="number" name="tax_amount" id="tax_amount" value="0" step="0.01">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="total">Grand Total (৳)</label>
                                <input type="number" name="total" id="total" value="0" step="0.01" style="font-weight: 800; color: var(--success);">
                            </div>
                            <div class="form-group">
                                <label for="advance">Advance Payment (৳)</label>
                                <input type="number" name="advance" id="advance" value="0" step="0.01">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="due">Due Amount (৳)</label>
                                <input type="number" name="due" id="due" value="0" step="0.01" style="font-weight: 800; color: var(--warning);">
                            </div>
                            <div class="form-group">
                                <label for="payment_method">Payment Method</label>
                                <select name="payment_method" id="payment_method">
                                    <option value="Cash">Cash</option>
                                    <option value="bKash">bKash</option>
                                    <option value="Nagad">Nagad</option>
                                    <option value="Rocket">Rocket</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                    <option value="Card">Card</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="note">Note / Remarks</label>
                            <textarea name="note" id="note" rows="3" placeholder="Add custom comments or notes here..."></textarea>
                        </div>
                        
                        <button type="submit" name="create_booking" class="btn-submit">
                            <i class="fa-solid fa-calendar-check"></i> Complete Booking
                        </button>
                    </div>
                    
                </div>
                
            </div>
        </form>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    const toggleBtn = document.getElementById('toggle-btn');
    const sidebar = document.getElementById('sidebar');
    const topbar = document.querySelector('.topbar');
    const main = document.querySelector('.main');
    
    if (toggleBtn) {
        toggleBtn.onclick = function(){
            sidebar.classList.toggle('close');
            topbar.classList.toggle('expand');
            main.classList.toggle('expand');
        }
    }

    // Initialize Flatpickr
    const checkinPicker = flatpickr("#checkin", {
        dateFormat: "Y-m-d",
        minDate: "today",
        onChange: function(selectedDates, dateStr, instance) {
            checkoutPicker.set("minDate", dateStr || "today");
            updateRoomAvailability();
        }
    });

    const checkoutPicker = flatpickr("#checkout", {
        dateFormat: "Y-m-d",
        minDate: "today",
        onChange: updateRoomAvailability
    });

    // Check availability dynamically via AJAX
    function updateRoomAvailability() {
        const checkinVal = document.getElementById('checkin').value;
        const checkoutVal = document.getElementById('checkout').value;
        
        if (!checkinVal || !checkoutVal) {
            // Keep all rooms visible/available by default
            document.querySelectorAll('.room-checkbox-label').forEach(label => {
                label.style.display = 'flex';
                const input = label.querySelector('.room-cb');
                input.disabled = false;
            });
            calculatePricing();
            return;
        }
        
        fetch(`get_available_rooms.php?checkin=${checkinVal}&checkout=${checkoutVal}`)
            .then(res => res.json())
            .then(bookedIds => {
                document.querySelectorAll('.room-checkbox-label').forEach(label => {
                    const input = label.querySelector('.room-cb');
                    const roomId = parseInt(input.value);
                    
                    if (bookedIds.includes(roomId)) {
                        // Room is booked! Hide it
                        label.style.display = 'none';
                        
                        // If it was checked, uncheck it
                        if (input.checked) {
                            input.checked = false;
                            label.style.borderColor = 'var(--slate-200)';
                            label.style.background = 'var(--slate-50)';
                        }
                    } else {
                        label.style.display = 'flex';
                        input.disabled = false;
                    }
                });
                
                // Recalculate pricing
                calculatePricing();
            })
            .catch(err => {
                console.error("Error fetching room availability:", err);
                calculatePricing();
            });
    }

    // Handle checkboxes highlight
    document.querySelectorAll('.room-cb').forEach(cb => {
        cb.addEventListener('change', function() {
            const parent = document.getElementById('room_label_' + this.value);
            if (parent) {
                if (this.checked) {
                    parent.style.borderColor = 'var(--primary)';
                    parent.style.background = 'rgba(37, 99, 235, 0.05)';
                } else {
                    parent.style.borderColor = 'var(--slate-200)';
                    parent.style.background = 'var(--slate-50)';
                }
            }
            calculatePricing();
        });
    });

    // Auto-calculate Pricing
    function calculatePricing() {
        const checkinVal = document.getElementById('checkin').value;
        const checkoutVal = document.getElementById('checkout').value;
        
        let nights = 0;
        if (checkinVal && checkoutVal) {
            const inDate = new Date(checkinVal + "T00:00:00");
            const outDate = new Date(checkoutVal + "T00:00:00");
            if (outDate > inDate) {
                nights = Math.round((outDate - inDate) / (1000 * 60 * 60 * 24));
            }
        }
        
        document.getElementById('nights-display').innerText = nights + ' Night' + (nights !== 1 ? 's' : '');
        
        let roomRateSum = 0;
        document.querySelectorAll('.room-cb:checked').forEach(cb => {
            roomRateSum += parseFloat(cb.dataset.price) || 0;
        });
        
        const subtotal = roomRateSum * nights;
        document.getElementById('subtotal').value = subtotal;
        
        updateTotalAndDue();
    }

    function updateTotalAndDue() {
        const subtotal = parseFloat(document.getElementById('subtotal').value) || 0;
        const resortDiscount = parseFloat(document.getElementById('resort_discount').value) || 0;
        const couponDiscount = parseFloat(document.getElementById('coupon_discount').value) || 0;
        const taxAmount = parseFloat(document.getElementById('tax_amount').value) || 0;
        
        const total = Math.max(0, subtotal - resortDiscount - couponDiscount + taxAmount);
        document.getElementById('total').value = total;
        
        const advance = parseFloat(document.getElementById('advance').value) || 0;
        const due = Math.max(0, total - advance);
        document.getElementById('due').value = due;
    }

    ['subtotal', 'resort_discount', 'coupon_discount', 'tax_amount', 'advance'].forEach(id => {
        document.getElementById(id).addEventListener('input', updateTotalAndDue);
    });

    // Set conditional field requirements based on status
    const statusSelect = document.getElementById('status');
    function checkStatusFields() {
        const isConfirmed = statusSelect.value === 'confirmed';
        const advanceInput = document.getElementById('advance');
        const paymentInput = document.getElementById('payment_method');
        
        if (isConfirmed) {
            paymentInput.required = true;
        } else {
            paymentInput.required = false;
        }
    }
    statusSelect.addEventListener('change', checkStatusFields);
    checkStatusFields();
    updateRoomAvailability();

</script>
</body>
</html>
