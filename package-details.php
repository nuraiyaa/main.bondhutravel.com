<?php
require_once('config/config.php');
include('head.php');
include('header.php');

$id = intval($_GET['id'] ?? 0);

if(!$id){
    echo "<h2 style='text-align:center;padding:100px;'>Invalid Package</h2>";
    include('footer.php');
    exit;
}

$query = "SELECT * FROM packages WHERE id='$id'";
$result = mysqli_query($mysqli, $query);
$pkg = mysqli_fetch_assoc($result);

if(!$pkg){
    echo "<h2 style='text-align:center;padding:100px;'>Package Not Found</h2>";
    include('footer.php');
    exit;
}
?>

<!-- GOOGLE FONTS & FA -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<!-- HERO SECTION -->
<section class="package-hero" style="background-image: url('assets/images/packages/<?php echo htmlspecialchars($pkg['image']); ?>');">
    <div class="overlay"></div>
    <div class="hero-content">
        <span class="hero-badge"><i class="fas fa-box-open"></i> Customized Package</span>
        <h1><?php echo htmlspecialchars($pkg['title']); ?></h1>
        <p class="tagline"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($pkg['location'] ?? 'Tour Location'); ?></p>
    </div>
</section>

<!-- MAIN LAYOUT CONTAINER -->
<div class="container" style="max-width: 1200px; margin: 0 auto; padding: 0 20px;">
    <div class="package-layout">

        <!-- LEFT SECTION -->
        <div class="package-left">
            
            <!-- GENERAL INFO CARD -->
            <div class="package-info-box">
                <div class="info-header">
                    <h2><?php echo htmlspecialchars($pkg['title']); ?></h2>
                    <div class="package-price">৳<?= number_format($pkg['price'] ?? 0) ?> <span>/ Person</span></div>
                </div>

                <div class="package-meta-grid">
                    <div class="meta-item">
                        <span class="meta-icon"><i class="fas fa-users"></i></span>
                        <div class="meta-text">
                            <small>Group Size</small>
                            <strong><?php echo htmlspecialchars($pkg['group_size'] ?? 'Group'); ?></strong>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="meta-icon"><i class="fas fa-calendar-alt"></i></span>
                        <div class="meta-text">
                            <small>Arrival On</small>
                            <strong><?php echo htmlspecialchars($pkg['arrival_on'] ?? 'flexible'); ?></strong>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="meta-icon"><i class="fas fa-plane-departure"></i></span>
                        <div class="meta-text">
                            <small>Arrival From</small>
                            <strong><?php echo htmlspecialchars($pkg['arrival_from'] ?? 'anywhere'); ?></strong>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="meta-icon"><i class="fas fa-bus"></i></span>
                        <div class="meta-text">
                            <small>Transport</small>
                            <strong><?php echo htmlspecialchars($pkg['transport'] ?? 'standard'); ?></strong>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="meta-icon"><i class="fas fa-map-marker-alt"></i></span>
                        <div class="meta-text">
                            <small>Destination</small>
                            <strong><?php echo htmlspecialchars($pkg['destination'] ?? 'package destination'); ?></strong>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="meta-icon"><i class="fas fa-hotel"></i></span>
                        <div class="meta-text">
                            <small>Accommodation</small>
                            <strong><?php echo htmlspecialchars($pkg['accommodation'] ?? 'hotels / resorts'); ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB CONTROLLER -->
            <div class="package-tabs">
                <div class="tab-menu">
                    <button class="tab-btn active" data-tab="package"><i class="fas fa-info-circle"></i> Description</button>
                    <button class="tab-btn" data-tab="itinerary"><i class="fas fa-route"></i> Itinerary</button>
                    <button class="tab-btn" data-tab="cost"><i class="fas fa-wallet"></i> Costs Detail</button>
                    <button class="tab-btn" data-tab="payment"><i class="fas fa-credit-card"></i> How to Pay</button>
                </div>

                <div class="tab-content">
                    <!-- DESCRIPTION -->
                    <div class="tab-pane active" id="package">
                        <div class="description-content">
                            <?php echo nl2br(htmlspecialchars($pkg['description'] ?? '')); ?>
                        </div>
                    </div>

                    <!-- ITINERARY -->
                    <div class="tab-pane" id="itinerary">
                        <div class="itinerary-timeline">
                            <?php
                            $days = explode("###", $pkg['itinerary'] ?? '');
                            $dayCount = 1;
                            $hasItinerary = false;
                            foreach($days as $day){
                                if(trim($day) && strpos($day, "||") !== false){
                                    $hasItinerary = true;
                                    list($title, $desc) = explode("||", $day);
                            ?>
                                <div class="timeline-item">
                                    <div class="timeline-badge"><?= $dayCount++ ?></div>
                                    <div class="timeline-content">
                                        <h4><?php echo htmlspecialchars(trim($title)); ?></h4>
                                        <p><?php echo htmlspecialchars(trim($desc)); ?></p>
                                    </div>
                                </div>
                            <?php 
                                }
                            }
                            if(!$hasItinerary) {
                                echo "<p style='color: var(--slate-600);'>No day-by-day itinerary is documented for this package.</p>";
                            }
                            ?>
                        </div>
                    </div>

                    <!-- COST -->
                    <div class="tab-pane" id="cost">
                        <div class="cost-grid-splits">
                            <div class="cost-box included">
                                <h4><i class="fas fa-check-circle" style="color: var(--success);"></i> Package Includes</h4>
                                <ul style="margin: 0; padding-left: 20px;">
                                    <?php 
                                    foreach(explode("\n", $pkg['cost_include'] ?? '') as $i){ 
                                        if(trim($i)){
                                    ?>
                                        <li><?php echo htmlspecialchars(trim($i)); ?></li>
                                    <?php 
                                        }
                                    } 
                                    ?>
                                </ul>
                            </div>
                            <div class="cost-box excluded">
                                <h4><i class="fas fa-times-circle" style="color: var(--danger);"></i> Package Excludes</h4>
                                <ul style="margin: 0; padding-left: 20px;">
                                    <?php 
                                    foreach(explode("\n", $pkg['cost_exclude'] ?? '') as $i){ 
                                        if(trim($i)){
                                    ?>
                                        <li><?php echo htmlspecialchars(trim($i)); ?></li>
                                    <?php 
                                        }
                                    } 
                                    ?>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- PAYMENT -->
                    <div class="tab-pane" id="payment">
                        <div class="payment-instructions-box">
                            <h4><i class="fas fa-shield-alt"></i> Payment Policy</h4>
                            <p><?php echo nl2br(htmlspecialchars($pkg['payment_method'] ?? '')); ?></p>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- RIGHT SIDEBAR -->
        <div class="package-sidebar">
            <?php
            $total_seats = intval($pkg['total_seats'] ?? 20);

            // Fetch Approved booked seats only
            $booked = mysqli_fetch_assoc(mysqli_query($mysqli,
                "SELECT SUM(persons) as total FROM bookings WHERE package_id='{$pkg['id']}' AND status='Approved'"
            ));

            $booked_seats = $booked['total'] ?? 0;
            $available = $total_seats - $booked_seats;
            ?>

            <div class="booking-card">
                <div class="seat-badge-indicator <?= ($available <= 0) ? 'full' : (($available <= 5) ? 'low' : 'available') ?>">
                    <?php if($available > 0): ?>
                        <i class="fas fa-chair"></i> <?= $available ?> Seats Available
                    <?php else: ?>
                        <i class="fas fa-ban"></i> Booking Full
                    <?php endif; ?>
                </div>

                <div class="booked-seats-summary">
                    <span>Group Capacity: <b><?= $total_seats ?></b></span>
                    <span>Reserved: <b><?= $booked_seats ?></b></span>
                </div>

                <div class="price-header-panel">
                    <small>Standard Package Rate</small>
                    <h3>৳<?= number_format($pkg['price']) ?> <span>/ person</span></h3>
                </div>

                <?php if($available > 0){ ?>
                    <form id="bookingForm">
                        <input type="hidden" name="package_id" value="<?php echo $pkg['id']; ?>">
                        
                        <div class="form-input-group">
                            <i class="fas fa-user"></i>
                            <input type="text" name="name" placeholder="Your Full Name" required>
                        </div>

                        <div class="form-input-group">
                            <i class="fas fa-users"></i>
                            <input type="number" name="persons" id="personsInput" max="<?php echo $available; ?>" min="1" value="1" placeholder="Number of Guests" oninput="calculateBookingTotal(<?= $pkg['price'] ?>)" required>
                        </div>

                        <div class="form-input-group">
                            <i class="fas fa-phone-alt"></i>
                            <input type="text" name="mobile" placeholder="Mobile Number" required>
                        </div>

                        <!-- Real-time calculation display -->
                        <div class="total-calc-display">
                            <span>Estimated Total:</span>
                            <strong id="estimatedTotalText">৳<?= number_format($pkg['price']) ?></strong>
                        </div>

                        <button type="submit" id="bookBtn">
                            <span class="btn-text"><i class="fas fa-paper-plane plane-icon"></i> Submit Booking Request</span>
                        </button>
                    </form>

                    <div class="query-box">
                        <div class="query-title">Need Assistance?</div>
                        <div class="query-actions-grid">
                            <a href="tel:+8801816974779" class="call-btn">
                                <i class="fas fa-phone-alt"></i> Call Agency
                            </a>
                            <a href="https://wa.me/8801877722850" target="_blank" class="whatsapp-btn">
                                <i class="fab fa-whatsapp"></i> WhatsApp
                            </a>
                        </div>
                    </div>
                <?php } else { ?>
                    <div class="full-capacity-notice">
                        <i class="fas fa-info-circle"></i>
                        <p>This customized package is fully booked. Please browse our other popular packages.</p>
                        <a href="trips.php" class="back-trips-btn">Browse Other Trips</a>
                    </div>
                <?php } ?>
            </div>
        </div>

    </div>
</div>

<!-- SUCCESS POPUP -->
<div id="successPopup" class="success-popup-overlay">
    <div class="popup-wrapper">
        <div class="popup-icon-check"><i class="fas fa-check"></i></div>
        <h3>Booking Request Sent!</h3>
        <p>Your pending package booking has been received. Redirecting you to the catalog...</p>
    </div>
</div>

<!-- STYLES -->
<style>
    /* VARIABLES */
    :root {
        --primary: #ff7a00;
        --primary-hover: #e06c00;
        --secondary: #00a8b5;
        --dark: #0f172a;
        --slate-50: #f8fafc;
        --slate-100: #f1f5f9;
        --slate-200: #e2e8f0;
        --slate-600: #475569;
        --slate-700: #334155;
        --slate-800: #1e293b;
        --success: #10b981;
        --success-light: rgba(16, 185, 129, 0.08);
        --warning: #f59e0b;
        --warning-light: rgba(245, 158, 11, 0.08);
        --danger: #ef4444;
        --danger-light: rgba(239, 68, 68, 0.08);
        --shadow-sm: 0 2px 4px rgba(0,0,0,0.02);
        --shadow-md: 0 10px 30px rgba(15, 23, 42, 0.05);
        --shadow-lg: 0 20px 40px rgba(15, 23, 42, 0.08);
        --radius-md: 12px;
        --radius-lg: 20px;
    }

    body {
        font-family: 'Plus Jakarta Sans', sans-serif !important;
        background-color: var(--slate-50) !important;
        color: var(--slate-800) !important;
    }

    /* HERO */
    .package-hero {
        position: relative;
        height: 400px;
        background-size: cover;
        background-position: center;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        text-align: center;
    }

    .package-hero .overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(15, 23, 42, 0.4) 0%, rgba(15, 23, 42, 0.75) 100%);
    }

    .package-hero .hero-content {
        position: relative;
        z-index: 2;
        max-width: 800px;
        padding: 0 20px;
    }

    .hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(10px);
        padding: 6px 16px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 15px;
        border: 1px solid rgba(255, 255, 255, 0.15);
    }

    .package-hero h1 {
        font-size: 44px;
        font-weight: 800;
        margin: 0 0 10px 0;
        letter-spacing: -1px;
        text-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }

    .package-hero .tagline {
        font-size: 18px;
        margin: 0;
        color: #e2e8f0;
        font-weight: 500;
    }

    @media (max-width: 768px) {
        .package-hero { height: 320px; }
        .package-hero h1 { font-size: 32px; }
        .package-hero .tagline { font-size: 15px; }
    }

    /* LAYOUT STRUCTURE */
    .package-layout {
        display: grid;
        grid-template-columns: 1fr 360px;
        gap: 40px;
        margin-top: -60px;
        margin-bottom: 80px;
        position: relative;
        z-index: 10;
    }

    @media (max-width: 991px) {
        .package-layout {
            grid-template-columns: 1fr;
            gap: 30px;
            margin-top: -30px;
        }
    }

    /* LEFT DETAILS CONTAINER */
    .package-info-box {
        background: #ffffff;
        border-radius: var(--radius-lg);
        padding: 30px;
        box-shadow: var(--shadow-md);
        border: 1px solid var(--slate-200);
    }

    .info-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        border-bottom: 1px solid var(--slate-100);
        padding-bottom: 20px;
        margin-bottom: 25px;
        flex-wrap: wrap;
        gap: 15px;
    }

    .info-header h2 {
        margin: 0;
        font-size: 24px;
        font-weight: 800;
        color: var(--dark);
        letter-spacing: -0.5px;
    }

    .package-price {
        font-size: 24px;
        font-weight: 800;
        color: var(--secondary);
    }

    .package-price span {
        font-size: 14px;
        color: var(--slate-600);
        font-weight: 500;
    }

    /* Meta Grid details */
    .package-meta-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    @media (max-width: 576px) {
        .package-meta-grid {
            grid-template-columns: 1fr;
        }
        .package-meta-grid .meta-item {
            grid-column: span 1 !important;
        }
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 15px;
        background: var(--slate-50);
        border: 1px solid var(--slate-200);
        border-radius: var(--radius-md);
        padding: 14px 18px;
    }

    .meta-icon {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: var(--slate-100);
        color: var(--slate-700);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    .meta-text {
        display: flex;
        flex-direction: column;
    }

    .meta-text small {
        font-size: 11px;
        color: var(--slate-600);
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.5px;
    }

    .meta-text strong {
        font-size: 14.5px;
        color: var(--dark);
        margin-top: 2px;
    }

    /* TABS */
    .package-tabs {
        margin-top: 35px;
    }

    .tab-menu {
        display: flex;
        background: var(--slate-100);
        padding: 6px;
        border-radius: var(--radius-md);
        border: 1px solid var(--slate-200);
        gap: 5px;
        overflow-x: auto;
        scrollbar-width: none;
    }

    .tab-menu::-webkit-scrollbar {
        display: none;
    }

    .tab-btn {
        padding: 10px 18px;
        border-radius: 8px;
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 700;
        color: var(--slate-700);
        background: transparent;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
    }

    .tab-btn:hover {
        color: var(--dark);
    }

    .tab-btn.active {
        background: #ffffff;
        color: var(--dark);
        box-shadow: var(--shadow-sm);
    }

    .tab-content {
        background: #ffffff;
        border-radius: var(--radius-lg);
        padding: 30px;
        border: 1px solid var(--slate-200);
        box-shadow: var(--shadow-md);
        margin-top: 15px;
        min-height: 200px;
    }

    .tab-pane {
        display: none;
        animation: fadeIn 0.3s ease;
    }

    .tab-pane.active {
        display: block;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(5px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .description-content {
        font-size: 15px;
        line-height: 1.8;
        color: var(--slate-700);
    }

    /* Timeline style */
    .itinerary-timeline {
        position: relative;
        padding-left: 30px;
    }

    .itinerary-timeline::before {
        content: '';
        position: absolute;
        left: 10px;
        top: 10px;
        bottom: 10px;
        width: 2px;
        background: var(--slate-200);
    }

    .timeline-item {
        position: relative;
        margin-bottom: 30px;
    }

    .timeline-item:last-child {
        margin-bottom: 0;
    }

    .timeline-badge {
        position: absolute;
        left: -30px;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: var(--primary);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 800;
        border: 3px solid #ffffff;
        box-shadow: 0 2px 5px rgba(255, 122, 0, 0.3);
    }

    .timeline-content h4 {
        margin: 0 0 8px 0;
        font-size: 15px;
        font-weight: 800;
        color: var(--dark);
    }

    .timeline-content p {
        margin: 0;
        font-size: 14px;
        line-height: 1.65;
        color: var(--slate-700);
    }

    .cost-grid-splits {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 25px;
    }

    @media (max-width: 576px) {
        .cost-grid-splits { grid-template-columns: 1fr; }
    }

    .cost-box {
        border-radius: var(--radius-md);
        padding: 20px;
        border: 1px solid transparent;
    }

    .cost-box.included {
        background: var(--success-light);
        border-color: rgba(16, 185, 129, 0.1);
    }

    .cost-box.excluded {
        background: var(--danger-light);
        border-color: rgba(239, 68, 68, 0.1);
    }

    .cost-box h4 {
        margin: 0 0 15px 0;
        font-size: 15px;
        font-weight: 800;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .cost-box ul {
        line-height: 1.8;
        font-size: 14px;
    }

    .payment-instructions-box {
        background: var(--slate-50);
        border: 1px solid var(--slate-200);
        border-radius: var(--radius-md);
        padding: 20px;
    }

    .payment-instructions-box h4 {
        margin: 0 0 15px 0;
        font-size: 15px;
        font-weight: 800;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .payment-instructions-box p {
        margin: 0;
        font-size: 14px;
        line-height: 1.6;
    }

    /* RIGHT SIDEBAR BOOKING CARD */
    .booking-card {
        background: #ffffff;
        border-radius: var(--radius-lg);
        padding: 30px;
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--slate-200);
        position: sticky;
        top: 100px;
    }

    .seat-badge-indicator {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px;
        border-radius: 30px;
        font-size: 14px;
        font-weight: 800;
        text-transform: uppercase;
        margin-bottom: 20px;
        border: 1px solid transparent;
    }

    .seat-badge-indicator.available { background: var(--success-light); color: var(--success); border-color: rgba(16, 185, 129, 0.15); }
    .seat-badge-indicator.low { background: var(--warning-light); color: var(--warning); border-color: rgba(245, 158, 11, 0.15); }
    .seat-badge-indicator.full { background: var(--danger-light); color: var(--danger); border-color: rgba(239, 68, 68, 0.15); }

    .booked-seats-summary {
        display: flex;
        justify-content: space-between;
        font-size: 12.5px;
        color: var(--slate-600);
        border-bottom: 1px solid var(--slate-100);
        padding-bottom: 15px;
        margin-bottom: 15px;
    }

    .price-header-panel {
        text-align: center;
        margin-bottom: 25px;
    }

    .price-header-panel small {
        font-size: 12px;
        color: var(--slate-600);
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.5px;
    }

    .price-header-panel h3 {
        margin: 5px 0 0 0;
        font-size: 32px;
        font-weight: 800;
        color: var(--dark);
    }

    .price-header-panel h3 span {
        font-size: 14px;
        color: var(--slate-600);
        font-weight: 500;
    }

    /* Inputs details */
    .form-input-group {
        display: flex;
        align-items: center;
        background: var(--slate-50);
        border: 1px solid var(--slate-200);
        border-radius: var(--radius-md);
        padding: 10px 16px;
        margin-bottom: 15px;
        transition: all 0.25s ease;
    }

    .form-input-group i {
        color: #94a3b8;
        font-size: 14px;
        width: 20px;
    }

    .form-input-group input {
        border: none;
        outline: none;
        background: transparent;
        width: 100%;
        margin-left: 10px;
        font-family: inherit;
        font-size: 13.5px;
        color: var(--slate-800);
    }

    .form-input-group input::placeholder {
        color: #94a3b8;
    }

    .form-input-group:focus-within {
        border-color: var(--primary);
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(255, 122, 0, 0.1);
    }

    .total-calc-display {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--slate-50);
        padding: 12px 16px;
        border-radius: var(--radius-md);
        border: 1px solid var(--slate-200);
        margin-bottom: 20px;
        font-size: 13.5px;
    }

    .total-calc-display strong {
        font-size: 16px;
        font-weight: 800;
        color: var(--primary);
    }

    #bookBtn {
        width: 100%;
        padding: 14px;
        border-radius: var(--radius-md);
        border: none;
        background: linear-gradient(135deg, var(--primary), var(--primary-hover));
        color: #ffffff;
        font-weight: 700;
        font-size: 14px;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(255, 122, 0, 0.25);
        transition: all 0.25s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    #bookBtn:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(255, 122, 0, 0.35);
    }

    #bookBtn:active {
        transform: scale(0.99);
    }

    /* Query helpers */
    .query-box {
        margin-top: 30px;
        border-top: 1px solid var(--slate-100);
        padding-top: 20px;
    }

    .query-title {
        text-align: center;
        font-size: 12.5px;
        color: var(--slate-600);
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 12px;
        letter-spacing: 0.5px;
    }

    .query-actions-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .call-btn, .whatsapp-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 12.5px;
        font-weight: 700;
        color: #ffffff;
        transition: all 0.2s ease;
    }

    .call-btn {
        background: #2563eb;
    }
    .call-btn:hover { background: #1d4ed8; }

    .whatsapp-btn {
        background: #16a34a;
    }
    .whatsapp-btn:hover { background: #15803d; }

    /* Empty state notice */
    .full-capacity-notice {
        text-align: center;
        padding: 20px 0;
    }

    .full-capacity-notice i {
        font-size: 32px;
        color: var(--danger);
        margin-bottom: 12px;
    }

    .full-capacity-notice p {
        font-size: 13.5px;
        color: var(--slate-600);
        line-height: 1.6;
        margin: 0 0 20px 0;
    }

    .back-trips-btn {
        display: inline-block;
        padding: 10px 20px;
        background: var(--slate-100);
        color: var(--slate-800);
        border: 1px solid var(--slate-200);
        border-radius: 8px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .back-trips-btn:hover {
        background: var(--slate-200);
    }

    /* POPUP */
    .success-popup-overlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.4);
        backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 10000;
        padding: 20px;
    }

    .success-popup-overlay.show {
        display: flex;
    }

    .popup-wrapper {
        background: #ffffff;
        border-radius: var(--radius-lg);
        padding: 30px;
        text-align: center;
        box-shadow: var(--shadow-lg);
        max-width: 380px;
        width: 100%;
        border: 1px solid var(--slate-200);
        animation: modalPopup 0.25s ease;
    }

    .popup-icon-check {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: var(--success-light);
        color: var(--success);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        margin: 0 auto 15px auto;
        border: 1px solid rgba(16, 185, 129, 0.1);
    }

    .popup-wrapper h3 {
        margin: 0 0 10px 0;
        font-size: 18px;
        font-weight: 800;
        color: var(--dark);
    }

    .popup-wrapper p {
        margin: 0;
        font-size: 13.5px;
        color: var(--slate-600);
        line-height: 1.6;
    }

    /* RESPONSIVE DESIGN IMPROVEMENTS */
    @media (max-width: 991px) {
        .package-sidebar {
            margin-top: 20px;
        }
        .booking-card {
            position: relative;
            top: auto;
            margin-top: 10px;
        }
    }

    @media (max-width: 768px) {
        .package-info-box {
            padding: 20px;
        }
        .tab-content {
            padding: 20px;
        }
        .booking-card {
            padding: 20px;
        }
        .info-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
        .info-header h2 {
            font-size: 20px;
        }
        .package-price {
            font-size: 20px;
        }
    }

    @media (max-width: 576px) {
        .package-info-box {
            padding: 15px;
        }
        .tab-content {
            padding: 15px;
        }
        .booking-card {
            padding: 15px;
        }
        .tab-btn {
            padding: 8px 12px;
            font-size: 12.5px;
        }
        .cost-grid-splits {
            gap: 15px;
        }
        .query-actions-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<!-- JAVASCRIPT LOGIC -->
<script>
    /* TAB CONTROLLER */
    document.querySelectorAll(".tab-btn").forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll(".tab-btn").forEach(b => b.classList.remove('active'));
            document.querySelectorAll(".tab-pane").forEach(p => p.classList.remove('active'));

            this.classList.add('active');
            document.getElementById(this.getAttribute('data-tab')).classList.add('active');
        });
    });

    /* REALTIME CALCULATION */
    function calculateBookingTotal(price) {
        const persons = parseInt(document.getElementById("personsInput").value) || 1;
        const total = price * persons;
        document.getElementById("estimatedTotalText").innerText = "৳" + total.toLocaleString();
    }

    /* AJAX BOOKING SUBMIT */
    document.addEventListener("DOMContentLoaded", function() {
        const form = document.getElementById("bookingForm");
        const btn = document.getElementById("bookBtn");

        if(!form) return;

        form.addEventListener("submit", function(e) {
            e.preventDefault();

            btn.disabled = true;
            btn.style.opacity = '0.8';
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';

            let formData = new FormData(form);

            fetch("book.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.status === "success"){
                    btn.innerHTML = '<i class="fas fa-check"></i> Request Submitted';
                    btn.style.background = 'var(--success)';
                    
                    const popup = document.getElementById("successPopup");
                    if(popup) {
                        popup.classList.add("show");
                    }

                    setTimeout(() => {
                        window.location.href = "trips.php";
                    }, 2200);
                } else {
                    alert(data.message);
                    btn.disabled = false;
                    btn.style.opacity = '1';
                    btn.innerHTML = '<span class="btn-text"><i class="fas fa-paper-plane plane-icon"></i> Submit Booking Request</span>';
                }
            })
            .catch(err => {
                console.error("AJAX Error:", err);
                alert("An error occurred during booking. Please try again.");
                btn.disabled = false;
                btn.style.opacity = '1';
                btn.innerHTML = '<span class="btn-text"><i class="fas fa-paper-plane plane-icon"></i> Submit Booking Request</span>';
            });
        });
    });
</script>

<?php include('footer.php'); ?>