<?php

include 'config/config.php';
date_default_timezone_set("Asia/Dhaka");
$boats = [];

$result = $mysqli->query("SELECT * FROM boat_packages WHERE status=1 ORDER BY id DESC");

while($row = $result->fetch_assoc()){
    $boats[] = $row;
}
$today = date("Y-m-d");

$destinations = ["TANGUAR HAOR", "PODMA"];

$showSuccess = false;
if (isset($_POST['confirmBooking'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $roomName = trim($_POST['room']);
    $roomNumber = intval($_POST['room_no']);
    $destination = trim($_POST['destination']);
    $checkin = trim($_POST['checkin']);
    $price = intval($_POST['price']);
    $person = intval($_POST['person']);
    $agentCode = trim($_POST['agent_code'] ?? '');
    $ac_option = trim($_POST['ac_option'] ?? 'AC');

    $total = $price * $person;

    $stmt = $mysqli->prepare("INSERT INTO boat_bookings 
        (room_no, room_name, ac_option, name, phone, agent_code, destination, checkin, person, price, total)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isssssssiii", $roomNumber, $roomName, $ac_option, $name, $phone, $agentCode, $destination, $checkin, $person, $price, $total);
        if ($stmt->execute()) {
            $showSuccess = true;
        }
        $stmt->close();
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<?php include 'head.php'; ?>
<?php include 'header.php'; ?>
<body>


<!-- VIDEO BACKGROUND -->
<video autoplay muted loop playsinline preload="metadata" id="bgVideo">
    <source src="assets/bg-video/boat.mp4" type="video/mp4">
</video>

<div class="overlay-dark"></div>

<div class="main-container">

<!-- LEFT CONTENT -->
<div class="left-content">

<!-- ╨Б╨п╨д╨╡ PROMO IMAGE -->
<div class="boat-hero-banner">
    <img src="assets/images/boat/promo.png" fetchpriority="high">
</div>

<!-- MOBILE FORM -->
<div class="mobile-form">
    <div class="modern-form">
        <h3>Book Your House Boat</h3>

        <form>
            

            <div class="custom-select">
                <div class="select-box">
                    <span class="selected">Select Destination</span>
                </div>

<div class="trip-type">

<div class="trip-toggle">

    <input type="radio" id="tanguar_m" name="destination_radio" value="TANGUAR HAOR" checked>
    <label for="tanguar_m">
        <span><i class="fa-solid fa-sailboat"></i></span>
        Tangua Haor
        <small>Sunamganj</small>
    </label>

    <input type="radio" id="podma_m" name="destination_radio" value="PODMA">
    <label for="podma_m">
        <span><i class="fa-solid fa-ship"></i></span>
        Podma
        <small>River</small>
    </label>

    <!-- ╨Б╨п╨д╨╡ MUST BE LAST -->
    <div class="toggle-slider"></div>

</div>
</div>

                <input type="hidden" name="destination">
            </div>

           <!-- CHECKIN -->
<div class="field">
    <label>Check-in</label>
    <div class="input-box">
<input type="text" id="checkinDateMobile">
<input type="hidden" name="checkin" id="checkinHidden">
    </div>
</div>

<!-- CHECKOUT -->
<div class="field">
    <label>Check-out</label>
    <div class="input-box">
        <input type="text" id="checkoutMobile" hidden>
    </div>
</div>
<div class="date-display">

    <div class="date-item">
        <span>Check-in</span>
        <h3 id="checkinTextMobile">--</h3>
        <small id="checkinDayMobile"></small>
    </div>

    <div class="date-item">
        <span>Check-out</span>
        <h3 id="checkoutTextMobile">--</h3>
        <small id="checkoutDayMobile"></small>
    </div>

</div>
            <button type="button" class="search-btn">Check Availability <i class="fa-brands fa-searchengin"></i></button>
        </form>
    </div>
</div>

<div class="room-section">

    <h3>Choose Your Room</h3>

    <div class="room-grid">

        <?php
        $rooms = [];
        $res = $mysqli->query("SELECT * FROM boat_rooms ORDER BY room_no ASC");
        if($res){
            while($row = $res->fetch_assoc()){
                $rooms[] = [
                    "room_no" => (int)$row['room_no'],
                    "name" => $row['room_name'],
                    "person" => (int)$row['max_person'],
                    "type" => $row['type'],
                    "washroom" => $row['washroom'],
                    "img" => $row['image'],
                    "price" => (int)$row['price'],
                    "non_ac_price" => (int)$row['non_ac_price'],
                    "ac_status" => $row['ac_status'],
                    "facilities" => explode(",", $row['facilities'])
                ];
            }
        }
        ?>

        <?php foreach($rooms as $room): ?>
        <?php $roomNo = $room['room_no']; ?>
        <div class="room-card" data-room="<?= $roomNo ?>" data-name="<?= htmlspecialchars($room['name']) ?>" data-price="<?= $room['price'] ?>" data-non-ac-price="<?= $room['non_ac_price'] ?>" data-max-person="<?= $room['person'] ?>">
            <div class="room-img-container">
                <img src="assets/images/rooms/<?= $room['img'] ?>" class="room-img" loading="lazy" decoding="async">
                <span class="room-badge"><?= htmlspecialchars($room['type']) ?></span>
            </div>
            
            <div class="room-details-content">
                <h4><?= htmlspecialchars($room['name']) ?></h4>
                <p class="room-spec">
                    <span><i class="fa-solid fa-users"></i> Up to <?= $room['person'] ?> Person</span>
                    <span><i class="fa-solid fa-bath"></i> <?= htmlspecialchars($room['washroom']) ?> Washroom</span>
                </p>
                <div class="price-box" style="flex-direction: column; align-items: flex-start; gap: 6px; margin-top: auto; border-top: 1px solid rgba(255, 255, 255, 0.08); padding-top: 12px; margin-bottom: 12px;">
                    <div style="display: flex; justify-content: space-between; width: 100%; align-items: center;">
                        <span class="price-lbl" style="font-size: 11px; color: rgba(255,255,255,0.6); text-transform: uppercase;">AC Rate</span>
                        <p class="price" style="font-size: 19px; font-weight: 800; color: #00ffcc; margin: 0;">৳<?= number_format($room['price']) ?></p>
                    </div>
                    <div style="display: flex; justify-content: space-between; width: 100%; align-items: center; opacity: 0.85;">
                        <span class="price-lbl" style="font-size: 10px; color: rgba(255,255,255,0.5); text-transform: uppercase;">Non-AC</span>
                        <p class="price" style="font-size: 15px; font-weight: 700; color: #ffb703; margin: 0;">৳<?= number_format($room['non_ac_price']) ?></p>
                    </div>
                </div>
                <div class="card-actions">
                    <button type="button" class="book-now-btn">Book Now</button>
                    <button type="button" class="view-btn">View Details</button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
</div>
</div>

</div>
<!-- RIGHT FORM -->
<div class="right-form">
<div class="modern-form">

<h3>Book Your House Boat</h3>

<form>

<div class="custom-select">
    <div class="select-box">
        <span class="selected">Select Destination</span>
    </div>

<div class="trip-toggle">

    <input type="radio" id="tanguar_d" name="destination_radio" value="TANGUAR HAOR" checked>
    <label for="tanguar_d">
        <span><i class="fa-solid fa-sailboat"></i></span>
        Tangua Haor
        <small>Sunamganj</small>
    </label>

    <input type="radio" id="podma_d" name="destination_radio" value="PODMA">
    <label for="podma_d">
        <span><i class="fa-solid fa-ship"></i></span>
        Podma
        <small>River</small>
    </label>

    <!-- ╨Б╨п╨д╨╡ MUST BE LAST -->
    <div class="toggle-slider"></div>

</div>

    <input type="hidden" name="destination">
</div>

<div class="field">
    <label>Check-in</label>
    <div class="input-box">
        <input type="text" id="checkinDateDesktop">
        <input type="hidden" name="checkin" id="checkinHidden">
    </div>
</div>

<div class="field">
    <label>Check-out</label>
    <div class="input-box">
        <input type="text" id="checkoutDesktop" hidden>
    </div>
</div>
<div class="date-display">

    <div class="date-item">
        <span>Check-in</span>
        <h3 id="checkinText">--</h3>
        <small id="checkinDay"></small>
    </div>

    <div class="date-item">
        <span>Check-out</span>
        <h3 id="checkoutText">--</h3>
        <small id="checkoutDay"></small>
    </div>

</div>
<button type="button" class="search-btn">Check Availability  <i class="fa-brands fa-searchengin"></i></button>

</form>

</div>
</div>

</div>

</div>
<!-- BOOKING MODAL -->
<div class="booking-modal" id="bookingModal">
    <div class="booking-box">
        <span class="close-book" id="closeBooking">✕</span>
        <h2>Confirm Your Booking</h2>
        
        <form method="POST">
            <input type="text" name="name" placeholder="Your Name" required>
            <input type="text" name="phone" placeholder="Phone Number" required>
            <input type="text" name="agent_code" placeholder="Agent Code - optional">

            <div class="field" style="margin-bottom: 15px; display: flex; flex-direction: column; gap: 4px; text-align: left; box-sizing: border-box; width: 100%;">
                <label style="font-size: 12px; opacity: 0.85; color: #fff; font-weight: 600;">Air Conditioning Preference *</label>
                <select name="ac_option" id="modalAcOption" class="modern-select" style="width: 100%; padding: 12px; border-radius: 10px; background: #1e293b; border: 1px solid rgba(255,255,255,0.15); color: #fff; outline: none; box-sizing: border-box;" required>
                    <!-- Options populated dynamically in JS -->
                </select>
            </div>

            <!-- AUTO DATA -->
            <input type="hidden" name="room" id="modalRoomName">
            <input type="hidden" name="room_no" id="modalRoomNo">
            <input type="hidden" name="destination" id="modalDestination">
            <input type="hidden" name="checkin" id="modalCheckin">
            <input type="hidden" name="price" id="modalPrice">
            <input type="hidden" name="person" id="modalPerson">

            <div class="booking-summary">
                <p><strong>Room:</strong> <span id="summaryRoom">--</span></p>
                <p><strong>Destination:</strong> <span id="summaryDestination">--</span></p>
                <p><strong>Check-in:</strong> <span id="summaryCheckin">--</span></p>
                <p><strong>Price per Person:</strong> ৳<span id="summaryPrice">0</span></p>
                <div class="person-select-wrapper">
                    <label for="bookingPerson"><strong>Number of Persons:</strong></label>
                    <select id="bookingPerson" class="modern-select">
                        <!-- Options filled in dynamically -->
                    </select>
                </div>
                <p class="total-cost"><strong>Total Cost:</strong> ৳<span id="summaryTotal">0</span></p>
            </div>

            <button type="submit" name="confirmBooking" class="confirm-btn">Confirm Booking</button>
        </form>
    </div>
</div>

<!-- SUCCESS POPUP -->
<div class="success-popup" id="successPopup">
    <div class="popup-box">
        <h3>🎉 Booking Confirmed</h3>
        <p>আমাদের প্রতিনিধি শীঘ্রই আপনার সাথে যোগাযোগ করবে</p>
        <button type="button" onclick="closeSuccess()">OK</button>
    </div>
</div>

<?php if($showSuccess): ?>
<script>
window.addEventListener("load", ()=>{
    document.getElementById("successPopup").style.display = "flex";
});
</script>
<?php endif; ?>

<?php include 'footer.php'; ?>

<script>
document.addEventListener("DOMContentLoaded", function() {
const forms = [
    {
        checkin: document.getElementById("checkinDateMobile"),
        checkout: document.getElementById("checkoutMobile")
    },
    {
        checkin: document.getElementById("checkinDateDesktop"),
        checkout: document.getElementById("checkoutDesktop")
    }
];

let selectedDestination = "TANGUAR HAOR";

/* DEFAULT TODAY */


/* FORMAT */
function formatTime(date){
    return date.toLocaleTimeString("en-GB", {
        hour:'2-digit',
        minute:'2-digit'
    });
}
function formatDate(date){
    return date.toLocaleDateString("en-GB", {
        day:'2-digit',
        month:'short',
        year:'numeric'
    });
    
}

function getDay(date){
    return date.toLocaleDateString("en-GB", {
        weekday:'long'
    });
}
function parseLocalDate(dateStr){

    // ╨Б╨п╨д╨╡ ╤А╨╢╨┐╤А╨╢╨╢╤А╨╢тФР T ╤А╨╢╨╡╤А╨╢тХЫ╤А╨╢╨е╤А╨╖╨Ч (mobile issue)
    if(dateStr.includes("T")){
        dateStr = dateStr.split("T")[0];
    }

    let parts = dateStr.split("-");
    return new Date(parts[0], parts[1]-1, parts[2]);
}
/* MAIN LOGIC */
function updateAllForms(){

    // ╨Б╨п╨д╨╡ MOBILE
    let mobileInput = document.getElementById("checkinDateMobile");

    if(mobileInput && mobileInput.value){

        let checkinDate = parseLocalDate(mobileInput.value);
        checkinDate.setHours(8,0,0);

        let checkout = new Date(checkinDate);

        if(selectedDestination === "TANGUAR HAOR"){
            checkout.setDate(checkinDate.getDate()+1);
            checkout.setHours(18,0,0);
        }

        if(selectedDestination === "PODMA"){
            checkout.setHours(18,0,0);
        }

        document.getElementById("checkinTextMobile").innerText =
            formatDate(checkinDate) + " 💫 " + formatTime(checkinDate);

        document.getElementById("checkinDayMobile").innerText =
            getDay(checkinDate);

        document.getElementById("checkoutTextMobile").innerText =
            formatDate(checkout) + " 💫 " + formatTime(checkout);

        document.getElementById("checkoutDayMobile").innerText =
            getDay(checkout);
    }

    // ╨Б╨п╨д╨╡ DESKTOP
    let desktopInput = document.getElementById("checkinDateDesktop");

    if(desktopInput && desktopInput.value){

        let checkinDate = parseLocalDate(desktopInput.value);
        checkinDate.setHours(8,0,0);

        let checkout = new Date(checkinDate);

        if(selectedDestination === "TANGUAR HAOR"){
            checkout.setDate(checkinDate.getDate()+1);
            checkout.setHours(18,0,0);
        }

        if(selectedDestination === "PODMA"){
            checkout.setHours(18,0,0);
        }

        document.getElementById("checkinText").innerText =
            formatDate(checkinDate) + "  💫 " + formatTime(checkinDate);

        document.getElementById("checkinDay").innerText =
            getDay(checkinDate);

        document.getElementById("checkoutText").innerText =
            formatDate(checkout) + " 💫 " + formatTime(checkout);

        document.getElementById("checkoutDay").innerText =
            getDay(checkout);
    }
}

/* DESTINATION RADIO */
document.querySelectorAll("input[name='destination_radio']").forEach(radio=>{
    radio.onchange = () => {

        selectedDestination = radio.value;

        let text = radio.value === "TANGUAR HAOR"
            ? "Tangua Haor, Sunamganj"
            : "Podma River";

        document.querySelectorAll(".selected").forEach(s=>{
            s.innerText = text;
        });

        /* ╨Б╨п╨д╨╡ ADD THIS */
        document.querySelectorAll(".modern-form h3").forEach(h=>{
            h.innerText = text;
        });

        document.querySelectorAll("input[name='destination']")
            .forEach(i=> i.value = selectedDestination);

        updateAllForms();
        checkAvailability();
    };
});
/* CHECKIN CHANGE */


window.addEventListener("load", ()=>{

    selectedDestination = "TANGUAR HAOR";

    // 🔥 hidden input set
    document.querySelectorAll("input[name='destination']")
        .forEach(i=> i.value = selectedDestination);

    // 🔥 TODAY DATE FORCE SET (IMPORTANT)
    let today = new Date().toISOString().split("T")[0];

    if(document.getElementById("checkinDateMobile")){
        document.getElementById("checkinDateMobile").value = today;
    }

    if(document.getElementById("checkinDateDesktop")){
        document.getElementById("checkinDateDesktop").value = today;
    }

    updateAllForms();

    // 🔥 FIRST LOAD AUTO CHECK
    checkAvailability();
});

/* flatpickr OUTSIDE */
flatpickr("#checkinDateMobile", {
    dateFormat: "Y-m-d",
    defaultDate: new Date(),
    minDate: "today",
    disableMobile: true,

    onReady: function(){
    updateAllForms();
},

    onChange: function(selectedDates, dateStr, instance){
    instance.input.value = dateStr;
    updateAllForms();
    setTimeout(()=>{
    checkAvailability();
},100);
}
});

flatpickr("#checkinDateDesktop", {
    dateFormat: "Y-m-d",
    defaultDate: new Date(),
    minDate: "today",

    onReady: function(){
    updateAllForms();
},

    onChange: function(selectedDates, dateStr, instance){
    instance.input.value = dateStr;
    updateAllForms();
    setTimeout(()=>{
    checkAvailability();
},100);
}
    
});


function getActiveCheckinDate() {
    if (window.innerWidth <= 768) {
        return document.getElementById("checkinDateMobile")?.value || "";
    } else {
        return document.getElementById("checkinDateDesktop")?.value || "";
    }
}

document.querySelectorAll("form").forEach(form => {

    form.addEventListener("submit", function(){

        let finalDate = getActiveCheckinDate();

        let checkinInput = form.querySelector("input[name='checkin']");
        if (checkinInput) {
            checkinInput.value = finalDate;
        }

    });

});


document.querySelectorAll(".search-btn").forEach(btn=>{
    btn.addEventListener("click", ()=>{

        let destination = selectedDestination;

        let checkin = "";

if(window.innerWidth <= 768){
    checkin = document.getElementById("checkinDateMobile")?.value;
}else{
    checkin = document.getElementById("checkinDateDesktop")?.value;
}

        if(!checkin){
            alert("Please select check-in date");
            return;
        }

        // ╨Б╨п╨д╨╡ SHOW ROOM SECTION
        document.querySelector(".room-section").style.opacity = "0";

setTimeout(()=>{
    document.querySelector(".room-section").style.opacity = "1";
}, 200);

        // ╨Б╨п╨д╨╡ RUN AVAILABILITY
        checkAvailability();

    });
});
let lastRequestId = 0;

async function checkAvailability(){

    let requestId = ++lastRequestId;

    let destination = selectedDestination.trim().toUpperCase();

    // 🔥 ALWAYS GET ACTIVE DATE
    let checkinDesktop = document.getElementById("checkinDateDesktop")?.value || "";
    let checkinMobile = document.getElementById("checkinDateMobile")?.value || "";

    let checkin = window.innerWidth <= 768
    ? checkinMobile
    : checkinDesktop;
    checkin = checkin.trim();

    console.log("CHECKING:", destination, checkin);

    if(!checkin) return;

    // RESET
    document.querySelectorAll(".room-card").forEach(card=>{

        card.classList.remove("not-available");

        let btn = card.querySelector(".view-btn");

        btn.innerText = "Checking...";
        btn.disabled = true;

    });

    try{

        let response = await fetch(
            `check_rooms.php?destination=${encodeURIComponent(destination)}&checkin=${encodeURIComponent(checkin)}&t=${Date.now()}`
        );

        let data = await response.json();

        if(requestId !== lastRequestId) return;

        console.log("BOOKED:", data);

        // STRING CONVERT
        console.log(data);
        let bookedRooms = data.rooms.map(String);
let fullBooked = data.full;

        document.querySelectorAll(".room-card").forEach(card=>{

            let roomNo = String(card.dataset.room);

            let btn = card.querySelector(".view-btn");
            let bookBtn = card.querySelector(".book-now-btn");

            // RESET
            card.classList.remove("not-available");

            if(fullBooked){

                card.classList.add("not-available");

                btn.innerText = "Fully Booked";
                btn.disabled = true;
                btn.style.pointerEvents = "none";
                btn.style.background = "#ef4444";
                btn.style.color = "#fff";

                if (bookBtn) {
                    bookBtn.disabled = true;
                    bookBtn.style.pointerEvents = "none";
                    bookBtn.style.opacity = "0.5";
                }

            }
            else if(bookedRooms.includes(roomNo)){

                card.classList.add("not-available");

                btn.innerText = "Not Available";
                btn.disabled = true;

                if (bookBtn) {
                    bookBtn.disabled = true;
                    bookBtn.style.pointerEvents = "none";
                    bookBtn.style.opacity = "0.5";
                }

            }
            else{

                card.classList.remove("not-available");

                btn.innerText = "View Details";
                btn.disabled = false;
                btn.style.pointerEvents = "auto";
                btn.style.background = "";
                btn.style.color = "";

                if (bookBtn) {
                    bookBtn.disabled = false;
                    bookBtn.style.pointerEvents = "auto";
                    bookBtn.style.opacity = "1";
                }

            }

        });

    }catch(error){

        console.log(error);

        document.querySelectorAll(".room-card").forEach(card=>{

            let btn = card.querySelector(".view-btn");
            let bookBtn = card.querySelector(".book-now-btn");

            btn.innerText = "View Details";
            btn.disabled = false;

            if (bookBtn) {
                bookBtn.disabled = false;
                bookBtn.style.pointerEvents = "auto";
                bookBtn.style.opacity = "1";
            }

        });

    }

}


document.querySelectorAll(".view-btn").forEach(btn=>{

    btn.addEventListener("click", (e)=>{

        e.preventDefault();

        let destination = document.querySelector("input[name='destination']").value;

        let checkin = document.getElementById("checkinDateDesktop")?.value ||
                      document.getElementById("checkinDateMobile")?.value;

        if(!checkin){
            alert("Please select check-in date");
            return;
        }

        if(!destination){
            alert("Please select destination");
            return;
        }

        let roomNo = btn.closest(".room-card").dataset.room;

        window.location.href =
        `boat-details.php?room=${roomNo}&destination=${encodeURIComponent(destination)}&checkin=${checkin}`;
    });

});

// BOOK NOW DIRECT ACTION
document.querySelectorAll(".book-now-btn").forEach(btn=>{
    btn.addEventListener("click", (e)=>{
        e.preventDefault();

        let destination = document.querySelector("input[name='destination']").value;
        let checkin = getActiveCheckinDate();

        if(!checkin){
            alert("Please select check-in date");
            return;
        }

        if(!destination){
            alert("Please select destination");
            return;
        }

        let card = btn.closest(".room-card");
        let roomNo = card.dataset.room;
        let roomName = card.dataset.name;
        let acPrice = parseInt(card.dataset.price);
        let nonAcPrice = parseInt(card.dataset.nonAcPrice);
        let maxPerson = parseInt(card.dataset.maxPerson);

        // Pre-fill hidden inputs
        document.getElementById("modalRoomName").value = roomName;
        document.getElementById("modalRoomNo").value = roomNo;
        document.getElementById("modalDestination").value = destination;
        document.getElementById("modalCheckin").value = checkin;

        // Pre-fill text elements
        document.getElementById("summaryRoom").innerText = roomName;
        document.getElementById("summaryDestination").innerText = destination;
        document.getElementById("summaryCheckin").innerText = checkin;

        // Populate AC options select
        let acSelect = document.getElementById("modalAcOption");
        acSelect.innerHTML = `
            <option value="AC" data-rate="${acPrice}">With AC (৳${acPrice.toLocaleString()} / Person)</option>
            <option value="Non-AC" data-rate="${nonAcPrice}">Without AC (৳${nonAcPrice.toLocaleString()} / Person)</option>
        `;
        acSelect.value = "AC"; // default

        // Populate person select
        let personSelect = document.getElementById("bookingPerson");
        personSelect.innerHTML = "";
        for (let i = 1; i <= maxPerson; i++) {
            let opt = document.createElement("option");
            opt.value = i;
            opt.innerText = i + " Person" + (i > 1 ? "s" : "");
            personSelect.appendChild(opt);
        }

        // Set default person to room capacity
        personSelect.value = maxPerson;
        document.getElementById("modalPerson").value = maxPerson;

        // Pricing helper
        window.updateModalPricing = function() {
            let selectedOpt = acSelect.options[acSelect.selectedIndex];
            let rate = parseInt(selectedOpt.dataset.rate);
            let personCount = parseInt(personSelect.value) || 1;

            document.getElementById("modalPrice").value = rate;
            document.getElementById("summaryPrice").innerText = rate.toLocaleString();
            document.getElementById("summaryTotal").innerText = (rate * personCount).toLocaleString();
        };

        // Run pricing initially
        updateModalPricing();

        // Show Modal
        document.getElementById("bookingModal").style.display = "flex";
    });
});

// Update total price dynamically
document.getElementById("bookingPerson").addEventListener("change", (e)=>{
    document.getElementById("modalPerson").value = e.target.value;
    if(window.updateModalPricing) window.updateModalPricing();
});

document.getElementById("modalAcOption").addEventListener("change", ()=>{
    if(window.updateModalPricing) window.updateModalPricing();
});

// Close Booking Modal
document.getElementById("closeBooking").addEventListener("click", ()=>{
    document.getElementById("bookingModal").style.display = "none";
});

// Close Success Popup
function closeSuccess(){
    document.getElementById("successPopup").style.display = "none";
}

// Close Modal on click outside
window.addEventListener("click", (e)=>{
    let modal = document.getElementById("bookingModal");
    if(e.target === modal){
        modal.style.display = "none";
    }
});
});
</script>
<style>
body{
    margin:0;
    font-family:'Poppins','Hind Siliguri',sans-serif;
    color:#fff;
    overflow-x:hidden;
}
.main-container{
    display:grid;
    grid-template-columns: minmax(0,1fr) 340px;
    gap:30px;

    max-width:1400px;
    margin:auto;
    padding:20px;

    position:relative;
    z-index:2;
}

/* LEFT */
.left-content{
    flex:1;
    width:100%;
}

#bgVideo{
    position:absolute;
    top:0;
    left:0;
    width:100%;
    height:100%;
    object-fit:cover;
    z-index:-2;
}

@media(max-width:768px){
    #bgVideo{
        object-position:center;
    }
}
.overlay-dark{
    position: fixed;
    inset:0;
    background:rgba(0,0,0,0.45);
    z-index:-1;
}




.right-form{
    position:sticky;
    top:120px;

    width:100%;
    max-width:340px;

    height:fit-content;
}
.right-form{
    scroll-behavior:smooth;
}
.right-form::-webkit-scrollbar{
    display:none;
}
.boat-hero-banner{
    position:relative;
    width:100%;
    border-radius:24px;
    overflow:hidden;
    margin-bottom:25px;

    /* ╨Б╨п╨д╨╡ glass + depth */
    background:linear-gradient(135deg, rgba(255,255,255,0.08), rgba(255,255,255,0.02));
    backdrop-filter: blur(20px);

    box-shadow:
        0 30px 80px rgba(0,0,0,0.6),
        inset 0 1px 2px rgba(255,255,255,0.2);

    transition: all 0.5s ease;

    isolation:isolate;
}

/* IMAGE */
.boat-hero-banner img{
    width:100%;
    height:auto;
    display:block;

    transform: scale(1.03);
    transition: all 0.6s ease;

    filter: contrast(1.05) saturate(1.1);
}

/* ╨Б╨п╨д╨╡ LIGHT GLOW OVERLAY */
.boat-hero-banner::after{
    content:"";
    position:absolute;
    inset:0;

    background:
        radial-gradient(circle at 20% 30%, rgba(0,255,255,0.15), transparent 40%),
        radial-gradient(circle at 80% 70%, rgba(0,200,255,0.12), transparent 40%);

    mix-blend-mode:screen;
    pointer-events:none;
}

/* ╨Б╨п╨д╨╡ SHINE SWEEP */
.boat-hero-banner::before{
    content:"";
    position:absolute;
    top:0;
    left:-80%;
    width:50%;
    height:100%;

    background:linear-gradient(
        120deg,
        transparent,
        rgba(255,255,255,0.35),
        transparent
    );

    transform:skewX(-20deg);
}

/* HOVER MAGIC */
.boat-hero-banner:hover::before{
    animation:shine 1.2s ease;
}

@keyframes shine{
    100%{ left:120%; }
}

/* ╨Б╨п╨д╨╡ FLOAT + PARALLAX FEEL */
.boat-hero-banner{
    animation:floatHero 6s ease-in-out infinite;
}

@keyframes floatHero{
    0%,100%{ transform:translateY(0); }
    50%{ transform:translateY(-8px); }
}

/* HOVER DEPTH */
.boat-hero-banner:hover{
    transform:translateY(-8px) scale(1.01);
}

.boat-hero-banner:hover img{
    transform:scale(1.06);
}
@media(max-width:768px){

    .boat-hero-banner{
        position:relative;
        top:0;
        right:0;

        width:100%;
        margin-bottom:15px;
        border-radius:14px;
        animation:none; /* mobile clean */
    }
.boat-hero-banner img{
     width:100%;
        height:auto;
        object-fit:cover;
        transform:none;
    }
}
.mobile-form{
    display:none;
}
.mobile-form{
    width:100%;
}

.mobile-form .modern-form{
    width:100%;
}
@media(max-width:1024px){
    .left-content{
        margin-right:0;
    }
}
@media(max-width:768px){
    .main-container{
        display:block; /* ╨Б╨п╨д╨╡ IMPORTANT */
        padding:12px;
    }

    .left-content{
        margin-right:0;
    }

    .right-form{
        display:none !important;
    }

    .mobile-form{
        display:block;
    }
}

@media(min-width:769px){
    .mobile-form{
        display:none;
    }
}

@media(min-width:768px){

    .boat-hero-banner{
        margin-bottom:15px;
    }
}

.modern-form{
    background: rgba(255,255,255,0.06);
    backdrop-filter: blur(20px);

    border-radius:20px;
    padding:25px;

    box-shadow:0 20px 60px rgba(0,0,0,0.6);

    border:1px solid rgba(255,255,255,0.15);
}

.field label{
    font-size:13px;
    margin-bottom:5px;
    display:block;
    opacity:0.8;
}

.input-box{
    background:rgba(255,255,255,0.08);
    border-radius:10px;
    padding:10px;
}

.input-box input{
    width:100%;
    background:transparent;
    border:none;
    outline:none;
    color:#fff;
}
.input-box input[type="date"]{
    appearance:none;
}
/* BUTTON */
.search-btn{
    width:100%;
    margin-top:15px;

    padding:12px;
    border:none;

    border-radius:12px;

    background:linear-gradient(135deg,#00c6ff,#0072ff);

    color:#fff;
    font-weight:600;

    cursor:pointer;

    transition:0.3s;
}

.search-btn:hover{
    transform:translateY(-2px);
    box-shadow:0 10px 30px rgba(0,0,0,0.4);
}
.date-display{
    background:#f4f4f4;
    border-radius:15px;
    padding:15px;
    color:#000;
    margin-top:10px;
}

.date-item{
    border-bottom:1px solid #ddd;
    padding:10px 0;
}

.date-item:last-child{
    border:none;
}

.date-item span{
    font-size:12px;
    color:#888;
}

.date-item h3{
    margin:5px 0;
    font-weight:700;
}

.date-item small{
    color:#666;
}
.trip-type{
    display:flex;
    gap:20px;
    margin-bottom:15px;
}

.trip-type label{
    display:flex;
    align-items:center;
    gap:6px;
    cursor:pointer;
    font-size:14px;
}

/*new radio  destination */
.trip-toggle{
    position:relative;
    display:flex;
    gap:6px;

    background:rgba(255,255,255,0.05);
    padding:6px;

    border-radius:16px;
    backdrop-filter:blur(20px);

    border:1px solid rgba(255,255,255,0.15);
    perspective:1000px;
    overflow:hidden;
}

/* ╨Б╨п╨д╨╡ SLIDER */
.toggle-slider{
    position:absolute;
    top:6px;
    left:6px;

    width:50%;
    height:calc(100% - 12px);

    border-radius:12px;

    background:linear-gradient(135deg,#00c6ff,#0072ff);

    transition:transform 0.4s cubic-bezier(.22,1,.36,1);

    z-index:1;
}

/* INPUT HIDE */
.trip-toggle input{
    display:none;
}

/* LABEL */
.trip-toggle label{
    flex:1;
    text-align:center;
    z-index:2;

    cursor:pointer;

    padding:10px 12px;

    border-radius:12px;

    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;

    font-size:13px;
    color:#aaa;

    transition:0.3s ease;
}

/* ICON */
.trip-toggle label span{
    font-size:18px;
}

/* SUBTEXT */
.trip-toggle label small{
    font-size:11px;
    opacity:0.6;
}

/* ACTIVE TEXT */
.trip-toggle input:checked + label{
    color:#fff;
    transform:scale(1.05);
}

/* ╨Б╨п╨д╨╡ SLIDER MOVE */
.trip-toggle input#podma_m:checked ~ .toggle-slider,
.trip-toggle input#podma_d:checked ~ .toggle-slider{
    transform:translateX(100%);
}

.trip-toggle input#tanguar_m:checked ~ .toggle-slider,
.trip-toggle input#tanguar_d:checked ~ .toggle-slider{
    transform:translateX(0%);
}
/* HOVER EFFECT */
.trip-toggle label:hover{
    color:#fff;
}

/* ╨Б╨п╨д╨╡ GLOW BORDER */
.trip-toggle::before{
    content:"";
    position:absolute;
    inset:0;
    border-radius:16px;

    background:linear-gradient(45deg,#00c6ff,#00ffcc);
    opacity:0.2;

    filter:blur(20px);
    z-index:0;
}




.trip-toggle input:checked + label{
    animation: pulseGlow 1.5s infinite alternate;
}

@keyframes pulseGlow{
    from{
        text-shadow:0 0 5px rgba(0,200,255,0.6);
    }
    to{
        text-shadow:0 0 15px rgba(0,200,255,1);
    }
}
.trip-toggle label{
    position:relative;
    overflow:hidden;
}
@media(max-width:768px){
    .toggle-slider{
        height:calc(100% - 10px);
    }
}
.ripple{
    position:absolute;
    width:100px;
    height:100px;

    background:rgba(255,255,255,0.4);
    border-radius:50%;

    top:50%;
    left:50%;

    transform:translate(-50%,-50%) scale(0);
    animation:rippleAnim 0.6s ease;
}
.flatpickr-day{
    font-size:14px !important;
    font-weight:500;
}

.flatpickr-day.selected{
    background:#0072ff !important;
    border:none;
}
@keyframes rippleAnim{
    to{
        transform:translate(-50%,-50%) scale(2);
        opacity:0;
    }
}

@media(max-width:768px){

    .modern-form{
        padding:18px;
        border-radius:16px;
    }

    .field{
        margin-bottom:10px;
    }

    .date-display{
        padding:12px;
    }

    .date-item h3{
        font-size:16px;
    }

    .search-btn{
        padding:14px;
        font-size:15px;
    }
}

.room-section{
    margin-top:30px;
    display:block;
    opacity:1;
    transition:0.3s;
}

.room-section.active{
    opacity:1;
}

.room-grid{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:20px;
}

@media(max-width:768px){
    .room-grid{
        grid-template-columns:repeat(2,1fr);
    }
}

/* =======================================
   REDESIGNED ROOM CARD & CONTAINER STYLES
   ======================================= */
.room-card {
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(16px);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    text-align: left;
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
}

.room-card:hover {
    transform: translateY(-6px);
    border-color: rgba(0, 198, 255, 0.3);
    box-shadow: 0 20px 40px rgba(0, 198, 255, 0.12);
}

.room-img-container {
    position: relative;
    width: 100%;
    height: 180px;
    overflow: hidden;
}

.room-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s cubic-bezier(0.165, 0.84, 0.44, 1);
}

.room-card:hover .room-img {
    transform: scale(1.08);
}

.room-badge {
    position: absolute;
    top: 15px;
    left: 15px;
    background: linear-gradient(135deg, #00c6ff, #0072ff);
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    padding: 6px 12px;
    border-radius: 20px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 4px 10px rgba(0, 114, 255, 0.3);
    z-index: 2;
}

.room-details-content {
    padding: 20px;
    display: flex;
    flex-direction: column;
    flex-grow: 1;
}

.room-details-content h4 {
    font-size: 20px;
    font-weight: 700;
    margin: 0 0 10px 0;
    color: #fff;
}

.room-spec {
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 13px;
    color: rgba(255, 255, 255, 0.7);
    margin: 0 0 15px 0;
}

.room-spec span {
    display: flex;
    align-items: center;
    gap: 8px;
}

.room-spec i {
    color: #00c6ff;
    width: 16px;
    text-align: center;
}

.price-box {
    margin-top: auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    padding-top: 15px;
    margin-bottom: 15px;
}

.price-lbl {
    font-size: 11px;
    color: rgba(255, 255, 255, 0.5);
    text-transform: uppercase;
    letter-spacing: 1px;
}

.room-card .price {
    font-size: 22px;
    font-weight: 800;
    color: #00ffcc;
    margin: 0;
}

.card-actions {
    display: flex;
    gap: 10px;
    width: 100%;
}

.book-now-btn {
    flex: 1;
    padding: 12px;
    border: none;
    border-radius: 12px;
    background: linear-gradient(135deg, #00ffcc, #00c6ff);
    color: #0b1c26;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
}

.book-now-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(0, 255, 204, 0.35);
}

.room-card .view-btn {
    flex: 1;
    margin-top: 0;
    padding: 12px;
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.05);
    color: #fff;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
}

.room-card .view-btn:hover {
    background: rgba(255, 255, 255, 0.15);
    border-color: rgba(255, 255, 255, 0.4);
}

/* Glassmorphic date display in availability check */
.date-display {
    background: rgba(255, 255, 255, 0.02) !important;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
    border-radius: 16px;
    padding: 15px;
    color: #fff !important;
    margin-top: 15px;
    backdrop-filter: blur(10px);
}

.date-item {
    border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
    padding: 10px 0;
}

.date-item:last-child {
    border: none !important;
}

.date-item span {
    font-size: 11px;
    color: rgba(255, 255, 255, 0.5) !important;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.date-item h3 {
    margin: 5px 0;
    font-size: 16px;
    font-weight: 600;
    color: #00ffcc !important;
}

.date-item small {
    color: rgba(255, 255, 255, 0.7) !important;
    font-size: 12px;
}

/* Availability states */
.not-available {
    opacity: 0.55 !important;
    filter: grayscale(100%);
}

.not-available .book-now-btn,
.not-available .view-btn {
    background: #ef4444 !important;
    color: #fff !important;
    cursor: not-allowed !important;
    pointer-events: none !important;
    opacity: 1 !important;
    border: none !important;
    box-shadow: none !important;
}

/* =======================================
   GLASSMORPHIC BOOKING MODAL & SUCCESS POPUP
   ======================================= */
.booking-modal, .success-popup {
    position: fixed;
    inset: 0;
    background: rgba(11, 28, 38, 0.75);
    backdrop-filter: blur(8px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 20px;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.booking-box, .popup-box {
    background: rgba(15, 23, 42, 0.95);
    backdrop-filter: blur(25px);
    border: 1px solid rgba(255, 255, 255, 0.15);
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    padding: 30px;
    border-radius: 24px;
    width: 100%;
    max-width: 440px;
    color: #fff;
    position: relative;
    transform: scale(0.95);
    animation: scaleUp 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
}

@keyframes scaleUp {
    to { transform: scale(1); }
}

.booking-box h2 {
    font-size: 24px;
    font-weight: 700;
    margin: 0 0 20px 0;
    background: linear-gradient(135deg, #00ffcc, #00c6ff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.booking-box input {
    width: 100%;
    padding: 12px 16px;
    margin: 8px 0 16px 0;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    background: rgba(255, 255, 255, 0.05);
    color: #fff;
    outline: none;
    transition: 0.3s;
    box-sizing: border-box;
}

.booking-box input:focus {
    border-color: #00ffcc;
    background: rgba(255, 255, 255, 0.08);
    box-shadow: 0 0 10px rgba(0, 255, 204, 0.2);
}

.booking-box input::placeholder {
    color: rgba(255, 255, 255, 0.4);
    font-size: 13px;
}

.booking-summary {
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    padding: 18px;
    border-radius: 16px;
    margin: 15px 0 20px 0;
}

.booking-summary p {
    margin: 6px 0;
    font-size: 14px;
    display: flex;
    justify-content: space-between;
    border-bottom: 1px dashed rgba(255, 255, 255, 0.05);
    padding-bottom: 6px;
}

.booking-summary p:last-of-type {
    border-bottom: none;
    padding-bottom: 0;
}

.person-select-wrapper {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 10px 0;
    padding-bottom: 8px;
    border-bottom: 1px dashed rgba(255, 255, 255, 0.05);
}

.modern-select {
    padding: 6px 12px;
    border-radius: 8px;
    background: rgba(15, 23, 42, 0.9);
    border: 1px solid rgba(255, 255, 255, 0.15);
    color: #fff;
    outline: none;
    cursor: pointer;
}

.total-cost {
    font-size: 16px !important;
    font-weight: 700;
    color: #00ffcc;
    margin-top: 10px !important;
}

.confirm-btn {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 12px;
    background: linear-gradient(135deg, #00c6ff, #0072ff);
    color: #fff;
    font-weight: 700;
    cursor: pointer;
    transition: 0.3s;
}

.confirm-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(0, 198, 255, 0.3);
}

.close-book {
    position: absolute;
    top: 15px;
    right: 15px;
    cursor: pointer;
    font-size: 20px;
    color: rgba(255, 255, 255, 0.5);
    transition: 0.3s;
}

.close-book:hover {
    color: #ff4d4d;
}

/* Success popup specific style */
.popup-box {
    text-align: center;
    max-width: 380px;
}

.popup-box h3 {
    font-size: 22px;
    color: #00ffcc;
    margin: 0 0 12px 0;
}

.popup-box p {
    font-size: 15px;
    color: rgba(255, 255, 255, 0.85);
    margin: 0 0 20px 0;
}

.popup-box button {
    padding: 12px 30px;
    border: none;
    border-radius: 10px;
    background: linear-gradient(135deg, #00ffcc, #00c6ff);
    color: #0b1c26;
    font-weight: 700;
    cursor: pointer;
    transition: 0.3s;
}

.popup-box button:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 255, 204, 0.3);
}

</style>

</body>
</html>