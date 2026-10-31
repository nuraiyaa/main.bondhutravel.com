<?php
require_once('config/config.php');
include('head.php');
include('header.php');

$id = intval($_GET['id'] ?? 0);

if(!$id){
    echo "<h2 style='text-align:center;padding:100px;'>Invalid Trip</h2>";
    include('footer.php');
    exit;
}

$query = "SELECT * FROM trips WHERE id='$id'";
$result = mysqli_query($mysqli, $query);
$trip = mysqli_fetch_assoc($result);

if(!$trip){
    echo "<h2 style='text-align:center;padding:100px;'>Trip Not Found</h2>";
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
<section class="trip-hero" style="background-image: url('assets/images/trip/<?php echo htmlspecialchars($trip['image']); ?>');">
    <div class="overlay"></div>
    <div class="hero-content">
        <span class="hero-badge"><i class="fas fa-sparkles"></i> Featured Trip</span>
        <h1><?php echo htmlspecialchars($trip['title']); ?></h1>
        <p class="tagline"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($trip['location'] ?? 'Tanguar Haor'); ?></p>
    </div>
</section>

<!-- MAIN CONTAINER -->
<div class="container" style="max-width: 1200px; margin: 0 auto; padding: 0 20px;">
    <div class="package-layout">

        <!-- LEFT CONTENT -->
        <div class="package-left">

            <!-- TRIP GENERAL INFO CARD -->
            <div class="package-info-box">
                <div class="info-header">
                    <h2><?php echo htmlspecialchars($trip['title']); ?></h2>
                    <div class="trip-price">৳<?= number_format($trip['price'] ?? 0) ?> <span>/ Person</span></div>
                </div>

                <div class="trip-meta-grid">
                    <div class="meta-item">
                        <span class="meta-icon"><i class="fas fa-map-marked-alt"></i></span>
                        <div class="meta-text">
                            <small>Destination</small>
                            <strong><?php echo htmlspecialchars($trip['location'] ?? 'N/A'); ?></strong>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="meta-icon"><i class="fas fa-calendar-day"></i></span>
                        <div class="meta-text">
                            <small>Start Date</small>
                            <strong><?php echo date("d M Y", strtotime($trip['trip_date'] ?? '')); ?></strong>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="meta-icon"><i class="fas fa-history"></i></span>
                        <div class="meta-text">
                            <small>Duration</small>
                            <strong><?php echo htmlspecialchars($trip['duration'] ?? ''); ?></strong>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="meta-icon"><i class="fas fa-users"></i></span>
                        <div class="meta-text">
                            <small>Group Size</small>
                            <strong><?php echo htmlspecialchars($trip['group_size'] ?? ''); ?></strong>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="meta-icon"><i class="fas fa-bus-alt"></i></span>
                        <div class="meta-text">
                            <small>Transport</small>
                            <strong><?php echo htmlspecialchars($trip['transport'] ?? ''); ?></strong>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="meta-icon"><i class="fas fa-plane-arrival"></i></span>
                        <div class="meta-text">
                            <small>Arrival From</small>
                            <strong><?php echo htmlspecialchars($trip['arrival_from'] ?? ''); ?></strong>
                        </div>
                    </div>

                    <div class="meta-item" style="grid-column: span 2;">
                        <span class="meta-icon"><i class="fas fa-hotel"></i></span>
                        <div class="meta-text">
                            <small>Accommodation</small>
                            <strong><?php echo htmlspecialchars($trip['accommodation'] ?? ''); ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <?php 
            $has_desc = !empty(trim($trip['description'] ?? ''));
            $has_itin = !empty(trim($trip['itinerary'] ?? '')) && trim($trip['itinerary']) !== 'No itinerary available';
            $has_cost = !empty(trim($trip['cost_include'] ?? '')) || !empty(trim($trip['cost_exclude'] ?? ''));
            $has_pay  = !empty(trim($trip['payment_method'] ?? ''));
            $has_package_tabs = $has_desc || $has_itin || $has_cost || $has_pay;
            if ($has_package_tabs):
            ?>
            <!-- TABS SECTION -->
            <div class="package-tabs">
                <div class="tab-menu">
                    <?php if ($has_desc): ?>
                        <button class="tab-btn active" data-tab="package"><i class="fas fa-info-circle"></i> Description</button>
                    <?php endif; ?>
                    <?php if ($has_itin): ?>
                        <button class="tab-btn <?= !$has_desc ? 'active' : '' ?>" data-tab="itinerary"><i class="fas fa-map-signs"></i> Itinerary</button>
                    <?php endif; ?>
                    <?php if ($has_cost): ?>
                        <button class="tab-btn <?= (!$has_desc && !$has_itin) ? 'active' : '' ?>" data-tab="cost"><i class="fas fa-wallet"></i> Costs Detail</button>
                    <?php endif; ?>
                    <?php if ($has_pay): ?>
                        <button class="tab-btn <?= (!$has_desc && !$has_itin && !$has_cost) ? 'active' : '' ?>" data-tab="payment"><i class="fas fa-credit-card"></i> How to Pay</button>
                    <?php endif; ?>
                </div>

                <div class="tab-content">
                    <?php if ($has_desc): ?>
                    <div class="tab-pane active" id="package">
                        <div class="description-content">
                            <?php echo nl2br(htmlspecialchars($trip['description'] ?? '')); ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($has_itin): ?>
                    <div class="tab-pane <?= !$has_desc ? 'active' : '' ?>" id="itinerary">
                        <div class="itinerary-timeline">
                            <?php 
                            $itinerary = $trip['itinerary'] ?? '';
                            echo nl2br(htmlspecialchars($itinerary));
                            ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($has_cost): ?>
                    <div class="tab-pane <?= (!$has_desc && !$has_itin) ? 'active' : '' ?>" id="cost">
                        <div class="cost-grid-splits">
                            <?php if (!empty(trim($trip['cost_include'] ?? ''))): ?>
                            <div class="cost-box included">
                                <h4><i class="fas fa-check-circle" style="color: var(--success);"></i> Package Includes</h4>
                                <p><?php echo nl2br(htmlspecialchars($trip['cost_include'] ?? '')); ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty(trim($trip['cost_exclude'] ?? ''))): ?>
                            <div class="cost-box excluded">
                                <h4><i class="fas fa-times-circle" style="color: var(--danger);"></i> Package Excludes</h4>
                                <p><?php echo nl2br(htmlspecialchars($trip['cost_exclude'] ?? '')); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($has_pay): ?>
                    <div class="tab-pane <?= (!$has_desc && !$has_itin && !$has_cost) ? 'active' : '' ?>" id="payment">
                        <div class="payment-instructions-box">
                            <h4><i class="fas fa-shield-alt"></i> Payment Policy</h4>
                            <p><?php echo nl2br(htmlspecialchars($trip['payment_method'] ?? '')); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT SIDEBAR -->
        <div class="package-sidebar">
            <?php
            $total_seats = $trip['total_seats'] ?? 20;

            $booked = mysqli_fetch_assoc(mysqli_query($mysqli,
                "SELECT SUM(persons) as total 
                 FROM trip_bookings 
                 WHERE trip_id='{$trip['id']}' AND status='Approved'"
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
                    <small>Starting Ticket Price</small>
                    <h3>৳<?= number_format($trip['price']) ?> <span>/ person</span></h3>
                </div>

                <?php if($available > 0){ ?>
                    <form id="bookingForm">
                        <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                        
                        <?php if(!empty($trip['couple_price']) && floatval($trip['couple_price']) > 0): ?>
                            <div class="package-selection-wrapper">
                                <label class="pkg-select-label"><i class="fas fa-sparkles" style="color: var(--primary);"></i> Choose Package Plan</label>
                                <div class="package-cards-grid">
                                    <!-- Standard Package Card -->
                                    <div class="pkg-card active" id="card_standard" onclick="selectPackageOption('Standard', <?= $trip['price'] ?>, <?= floatval($trip['couple_price']) ?>, <?= $available ?>)">
                                        <div class="pkg-card-radio"><i class="fas fa-check-circle"></i></div>
                                        <div class="pkg-card-info">
                                            <span class="pkg-card-title"><i class="fas fa-user" style="color: var(--secondary);"></i> Standard Pass</span>
                                            <span class="pkg-card-price">৳<?= number_format($trip['price']) ?> <small>/ person</small></span>
                                        </div>
                                    </div>

                                    <!-- Couple Package Card -->
                                    <div class="pkg-card couple-card" id="card_couple" onclick="selectPackageOption('Couple', <?= $trip['price'] ?>, <?= floatval($trip['couple_price']) ?>, <?= $available ?>)">
                                        <div class="pkg-badge-tag"><i class="fas fa-heart"></i> 2 Persons</div>
                                        <div class="pkg-card-radio"><i class="far fa-circle"></i></div>
                                        <div class="pkg-card-info">
                                            <span class="pkg-card-title"><i class="fas fa-heart" style="color: #ec4899;"></i> Couple Special</span>
                                            <span class="pkg-card-price">৳<?= number_format($trip['couple_price']) ?> <small style="display:block; font-size:9.5px; color:#db2777; font-weight:700;">(For 2 Persons / 2 Seats)</small></span>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="booking_type" id="booking_type_val" value="Standard">
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="booking_type" id="booking_type_val" value="Standard">
                        <?php endif; ?>

                        <div class="form-input-group">
                            <i class="fas fa-user"></i>
                            <input type="text" name="name" placeholder="Your Full Name" required>
                        </div>

                        <div class="form-input-group">
                            <i class="fas fa-users" id="personsInputIcon"></i>
                            <input type="number" name="persons" id="personsInput" max="<?php echo $available; ?>" min="1" value="1" placeholder="Number of Guests" oninput="calculateTripBookingTotal(<?= $trip['price'] ?>, <?= floatval($trip['couple_price'] ?? 0) ?>, <?= $available ?>)" required>
                        </div>

                        <!-- Dynamic Couple Notice Box -->
                        <div id="coupleNoticeBox" style="display: none; font-size: 12px; font-weight: 700; color: #db2777; background: #fce7f3; padding: 8px 12px; border-radius: 10px; border: 1px solid #f472b6; margin-bottom: 15px;">
                            <i class="fas fa-heart"></i> <span id="coupleNoticeText">Couple Package includes 2 Persons (2 Reserved Seats).</span>
                        </div>

                        <div class="form-input-group">
                            <i class="fas fa-phone-alt"></i>
                            <input type="text" name="mobile" placeholder="Mobile Number" required>
                        </div>

                        <!-- Real-time calculation display -->
                        <div class="total-calc-display" id="totalCalcBox">
                            <span>Estimated Total:</span>
                            <strong id="estimatedTotalText">৳<?= number_format($trip['price']) ?></strong>
                        </div>

                        <button type="submit" id="bookBtn">
                            <span class="btn-text"><i class="fas fa-paper-plane plane-icon"></i> Submit Reservation Request</span>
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
                        <p>This trip package is fully booked. Please browse our other upcoming popular trips.</p>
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
        <p>Your pending trip booking has been received. Redirecting you to the catalog...</p>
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
    .trip-hero {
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

    .trip-hero .overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(15, 23, 42, 0.4) 0%, rgba(15, 23, 42, 0.75) 100%);
    }

    .trip-hero .hero-content {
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

    .trip-hero h1 {
        font-size: 44px;
        font-weight: 800;
        margin: 0 0 10px 0;
        letter-spacing: -1px;
        text-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }

    .trip-hero .tagline {
        font-size: 18px;
        margin: 0;
        color: #e2e8f0;
        font-weight: 500;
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

    .trip-price {
        font-size: 24px;
        font-weight: 800;
        color: var(--secondary);
    }

    .trip-price span {
        font-size: 14px;
        color: var(--slate-600);
        font-weight: 500;
    }

    /* Meta Grid details */
    .trip-meta-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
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

    .description-content, .itinerary-timeline {
        font-size: 15px;
        line-height: 1.8;
        color: var(--slate-700);
    }

    .cost-grid-splits {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 25px;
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

    .cost-box p {
        margin: 0;
        font-size: 14px;
        line-height: 1.6;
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

    /* PACKAGE CARD SELECTOR STYLES */
    /* PREMIUM PACKAGE SELECTION UI */
    .package-selection-wrapper {
        margin-bottom: 20px;
        background: linear-gradient(145deg, #f8fafc, #f1f5f9);
        padding: 16px;
        border-radius: var(--radius-md);
        border: 1px solid var(--slate-200);
        box-shadow: inset 0 2px 4px rgba(0,0,0,0.02);
    }

    .pkg-select-label {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 800;
        color: var(--dark);
        text-transform: uppercase;
        letter-spacing: 0.8px;
        margin-bottom: 12px;
    }

    .package-cards-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }

    .pkg-card {
        position: relative;
        background: #ffffff;
        border: 2px solid var(--slate-200);
        border-radius: 12px;
        padding: 14px 12px;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        display: flex;
        align-items: flex-start;
        gap: 10px;
        user-select: none;
        box-shadow: 0 2px 6px rgba(0,0,0,0.03);
    }

    .pkg-card:hover {
        border-color: var(--primary);
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(255, 122, 0, 0.15);
    }

    .pkg-card.active {
        background: linear-gradient(145deg, #ffffff, #fff7ed);
        border-color: var(--primary);
        box-shadow: 0 8px 22px rgba(255, 122, 0, 0.22);
    }

    .pkg-card.couple-card.active {
        background: linear-gradient(145deg, #ffffff, #fdf2f8);
        border-color: #ec4899;
        box-shadow: 0 8px 22px rgba(236, 72, 153, 0.25);
    }

    .pkg-card-radio {
        font-size: 18px;
        color: #cbd5e1;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-top: 2px;
        transition: all 0.25s ease;
    }

    .pkg-card.active .pkg-card-radio {
        color: var(--primary);
        transform: scale(1.15);
    }

    .pkg-card.couple-card.active .pkg-card-radio {
        color: #ec4899;
        transform: scale(1.15);
    }

    .pkg-card-info {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .pkg-card-title {
        font-size: 13px;
        font-weight: 800;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .pkg-card-price {
        font-size: 15px;
        font-weight: 800;
        color: var(--dark);
        line-height: 1.2;
    }

    .pkg-card-price small {
        font-size: 10.5px;
        color: var(--slate-600);
        font-weight: 700;
    }

    .pkg-badge-tag {
        position: absolute;
        top: -10px;
        right: 8px;
        background: linear-gradient(135deg, #ec4899, #f43f5e);
        color: #ffffff;
        font-size: 9px;
        font-weight: 800;
        padding: 3px 9px;
        border-radius: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 4px 10px rgba(236, 72, 153, 0.35);
        display: flex;
        align-items: center;
        gap: 3px;
        animation: pulseTag 2s infinite;
    }

    @keyframes pulseTag {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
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

    /* ===== RESPONSIVE DESIGN ===== */

    /* TABLET (max-width: 991px) */
    @media (max-width: 991px) {
        .package-layout {
            grid-template-columns: 1fr;
            gap: 25px;
            margin-top: -30px;
        }
        .package-sidebar {
            margin-top: 0;
        }
        .booking-card {
            position: relative;
            top: auto;
            margin-top: 0;
        }
    }

    /* SMALL TABLET / LARGE PHONE (max-width: 768px) */
    @media (max-width: 768px) {
        .trip-hero {
            height: 280px;
        }
        .trip-hero h1 {
            font-size: 26px;
            letter-spacing: -0.5px;
        }
        .trip-hero .tagline {
            font-size: 14px;
        }
        .hero-badge {
            font-size: 11px;
            padding: 5px 12px;
        }
        .package-layout {
            margin-top: -20px;
            gap: 20px;
            margin-bottom: 50px;
        }
        .package-info-box {
            padding: 20px;
            border-radius: 16px;
        }
        .info-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .info-header h2 {
            font-size: 20px;
        }
        .trip-price {
            font-size: 20px;
        }
        .trip-meta-grid {
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .meta-item {
            padding: 12px 14px;
            gap: 10px;
        }
        .meta-icon {
            width: 32px;
            height: 32px;
            font-size: 14px;
        }
        .meta-text small {
            font-size: 10px;
        }
        .meta-text strong {
            font-size: 13px;
        }
        .package-tabs {
            margin-top: 25px;
        }
        .tab-menu {
            padding: 4px;
            gap: 3px;
        }
        .tab-btn {
            padding: 8px 14px;
            font-size: 12.5px;
            gap: 5px;
        }
        .tab-btn i {
            font-size: 11px;
        }
        .tab-content {
            padding: 20px;
            border-radius: 16px;
            margin-top: 10px;
        }
        .description-content, .itinerary-timeline {
            font-size: 14px;
            line-height: 1.7;
        }
        .cost-grid-splits {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        .cost-box {
            padding: 16px;
        }
        .cost-box h4 {
            font-size: 14px;
            margin-bottom: 10px;
        }
        .cost-box p {
            font-size: 13px;
        }
        .payment-instructions-box {
            padding: 16px;
        }
        .payment-instructions-box h4 {
            font-size: 14px;
        }
        .payment-instructions-box p {
            font-size: 13px;
        }
        .booking-card {
            padding: 20px;
            border-radius: 16px;
        }
        .seat-badge-indicator {
            font-size: 12.5px;
            padding: 8px;
            margin-bottom: 16px;
        }
        .booked-seats-summary {
            font-size: 12px;
            padding-bottom: 12px;
            margin-bottom: 12px;
        }
        .price-header-panel {
            margin-bottom: 20px;
        }
        .price-header-panel h3 {
            font-size: 28px;
        }
        .price-header-panel h3 span {
            font-size: 13px;
        }
        .package-selection-wrapper {
            padding: 14px;
        }
        .package-cards-grid {
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .pkg-card {
            padding: 12px 10px;
            border-radius: 10px;
        }
        .pkg-card-title {
            font-size: 11.5px;
        }
        .pkg-card-price {
            font-size: 13px;
        }
        .pkg-card-price small {
            font-size: 9.5px;
        }
        .pkg-badge-tag {
            font-size: 8px;
            padding: 2px 7px;
            top: -8px;
            right: 6px;
        }
        .form-input-group {
            padding: 10px 14px;
            margin-bottom: 12px;
        }
        .form-input-group input {
            font-size: 13px;
        }
        .total-calc-display {
            padding: 10px 14px;
            margin-bottom: 16px;
            font-size: 13px;
        }
        .total-calc-display strong {
            font-size: 15px;
        }
        #bookBtn {
            padding: 12px;
            font-size: 13.5px;
        }
        .query-box {
            margin-top: 20px;
            padding-top: 16px;
        }
        .query-title {
            font-size: 13px;
        }
        .query-actions-grid {
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .call-btn, .whatsapp-btn {
            font-size: 12.5px;
            padding: 10px;
        }
        /* Popup */
        .popup-wrapper {
            padding: 24px;
            max-width: 320px;
        }
        .popup-wrapper h3 {
            font-size: 16px;
        }
        .popup-wrapper p {
            font-size: 12.5px;
        }
    }

    /* MOBILE PHONE (max-width: 576px) */
    @media (max-width: 576px) {
        .trip-hero {
            height: 220px;
        }
        .trip-hero h1 {
            font-size: 22px;
        }
        .trip-hero .tagline {
            font-size: 13px;
        }
        .hero-badge {
            font-size: 10px;
            padding: 4px 10px;
            margin-bottom: 10px;
        }
        .package-layout {
            margin-top: -15px;
            gap: 16px;
            margin-bottom: 40px;
            padding: 0;
        }
        .package-info-box {
            padding: 16px;
            border-radius: 14px;
        }
        .info-header h2 {
            font-size: 18px;
        }
        .trip-price {
            font-size: 18px;
        }
        .trip-meta-grid {
            grid-template-columns: 1fr;
            gap: 10px;
        }
        .trip-meta-grid .meta-item {
            grid-column: span 1 !important;
        }
        .meta-item {
            padding: 10px 12px;
        }
        .tab-menu {
            padding: 3px;
            gap: 2px;
            -webkit-overflow-scrolling: touch;
        }
        .tab-btn {
            padding: 7px 10px;
            font-size: 11.5px;
            gap: 4px;
        }
        .tab-content {
            padding: 16px;
            border-radius: 14px;
        }
        .description-content, .itinerary-timeline {
            font-size: 13.5px;
        }
        .booking-card {
            padding: 16px;
            border-radius: 14px;
        }
        .seat-badge-indicator {
            font-size: 11.5px;
            padding: 7px;
            border-radius: 20px;
        }
        .price-header-panel h3 {
            font-size: 24px;
        }
        .price-header-panel small {
            font-size: 10.5px;
        }
        .package-selection-wrapper {
            padding: 12px;
        }
        .package-cards-grid {
            grid-template-columns: 1fr;
            gap: 10px;
        }
        .pkg-card {
            padding: 14px 12px;
        }
        .pkg-card-title {
            font-size: 13px;
        }
        .pkg-card-price {
            font-size: 14px;
        }
        .pkg-badge-tag {
            font-size: 9px;
            top: -9px;
        }
        .form-input-group {
            padding: 9px 12px;
            margin-bottom: 10px;
        }
        .form-input-group i {
            font-size: 13px;
            width: 18px;
        }
        .form-input-group input {
            font-size: 13px;
            margin-left: 8px;
        }
        #coupleNoticeBox {
            font-size: 11px !important;
            padding: 7px 10px !important;
        }
        .total-calc-display {
            padding: 10px 12px;
            font-size: 12.5px;
            margin-bottom: 14px;
        }
        .total-calc-display strong {
            font-size: 14px;
        }
        #bookBtn {
            padding: 12px;
            font-size: 13px;
            border-radius: 10px;
        }
        .query-box {
            margin-top: 16px;
            padding-top: 14px;
        }
        .query-title {
            font-size: 12.5px;
            margin-bottom: 10px;
        }
        .query-actions-grid {
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .call-btn, .whatsapp-btn {
            font-size: 12px;
            padding: 9px;
            border-radius: 8px;
        }
    }

    /* VERY SMALL PHONE (max-width: 400px) */
    @media (max-width: 400px) {
        .trip-hero {
            height: 180px;
        }
        .trip-hero h1 {
            font-size: 19px;
        }
        .hero-badge {
            font-size: 9px;
        }
        .package-info-box, .tab-content, .booking-card {
            padding: 14px;
            border-radius: 12px;
        }
        .info-header h2 {
            font-size: 16px;
        }
        .trip-price {
            font-size: 16px;
        }
        .price-header-panel h3 {
            font-size: 22px;
        }
        .tab-btn {
            padding: 6px 8px;
            font-size: 11px;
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

    /* PACKAGE CARD SELECTION & REALTIME CALCULATION */
    function selectPackageOption(type, price, couplePrice, available) {
        const hiddenInput = document.getElementById("booking_type_val");
        if(hiddenInput) hiddenInput.value = type;

        const stdCard = document.getElementById("card_standard");
        const coupleCard = document.getElementById("card_couple");
        const input = document.getElementById("personsInput");

        if (type === 'Couple') {
            if(stdCard) {
                stdCard.classList.remove("active");
                stdCard.querySelector(".pkg-card-radio").innerHTML = '<i class="far fa-circle"></i>';
            }
            if(coupleCard) {
                coupleCard.classList.add("active");
                coupleCard.querySelector(".pkg-card-radio").innerHTML = '<i class="fas fa-check-circle"></i>';
            }
            if (input) {
                let val = parseInt(input.value) || 2;
                if (val < 2) val = 2;
                if (val % 2 !== 0) val += 1;
                input.value = val;
                input.min = 2;
                input.step = 2;
            }
        } else {
            if(coupleCard) {
                coupleCard.classList.remove("active");
                coupleCard.querySelector(".pkg-card-radio").innerHTML = '<i class="far fa-circle"></i>';
            }
            if(stdCard) {
                stdCard.classList.add("active");
                stdCard.querySelector(".pkg-card-radio").innerHTML = '<i class="fas fa-check-circle"></i>';
            }
            if (input) {
                input.value = 1;
                input.min = 1;
                input.step = 1;
            }
        }

        calculateTripBookingTotal(price, couplePrice, available);
    }

    function calculateTripBookingTotal(price, couplePrice = 0, available = 99) {
        const typeVal = document.getElementById("booking_type_val");
        const bookingType = typeVal ? typeVal.value : 'Standard';
        const input = document.getElementById("personsInput");
        const icon = document.getElementById("personsInputIcon");
        const noticeBox = document.getElementById("coupleNoticeBox");
        const noticeText = document.getElementById("coupleNoticeText");
        let persons = parseInt(input.value) || 1;
        
        let total = 0;
        if (bookingType === 'Couple' && couplePrice > 0) {
            if (persons < 2) persons = 2;
            if (persons % 2 !== 0) persons += 1;
            input.value = persons;
            input.placeholder = "Number of Persons (e.g. 2, 4, 6)";
            if(icon) icon.className = "fas fa-heart";
            if(noticeBox) noticeBox.style.display = "block";
            
            const coupleCount = Math.ceil(persons / 2);
            if(noticeText) noticeText.innerText = persons + " Persons (" + coupleCount + " Couple Package) = 2 Reserved Seats per Couple";
            
            const maxPersons = Math.max(2, Math.floor(available / 2) * 2);
            input.max = maxPersons;
            total = coupleCount * couplePrice;
        } else {
            input.placeholder = "Number of Persons";
            if(icon) icon.className = "fas fa-users";
            if(noticeBox) noticeBox.style.display = "none";
            input.max = available;
            total = persons * price;
        }
        document.getElementById("estimatedTotalText").innerText = "৳" + total.toLocaleString();
    }

    /* AJAX RESERVATION SUBMIT */
    document.addEventListener("DOMContentLoaded", function() {
        const form = document.getElementById("bookingForm");
        const btn = document.getElementById("bookBtn");

        if(!form) return;

        form.addEventListener("submit", function(e) {
            e.preventDefault();

            // Disable button & animate status
            btn.disabled = true;
            btn.style.opacity = '0.8';
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';

            let formData = new FormData(form);

            fetch("book-trip.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.status === "success"){
                    btn.innerHTML = '<i class="fas fa-check"></i> Submitted Successfully';
                    btn.style.background = 'var(--success)';
                    
                    // Show modal
                    const popup = document.getElementById("successPopup");
                    if(popup) {
                        popup.classList.add("show");
                    }

                    // Redirect after timeout
                    setTimeout(() => {
                        window.location.href = "trips.php";
                    }, 2200);
                } else {
                    alert(data.message);
                    btn.disabled = false;
                    btn.style.opacity = '1';
                    btn.innerHTML = '<span class="btn-text"><i class="fas fa-paper-plane plane-icon"></i> Submit Reservation Request</span>';
                }
            })
            .catch(err => {
                console.error("AJAX Error:", err);
                alert("An error occurred during booking. Please try again.");
                btn.disabled = false;
                btn.style.opacity = '1';
                btn.innerHTML = '<span class="btn-text"><i class="fas fa-paper-plane plane-icon"></i> Submit Reservation Request</span>';
            });
        });
    });
</script>

<?php include('footer.php'); ?>