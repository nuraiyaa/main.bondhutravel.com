<!DOCTYPE html>
<html lang="en">
    <meta charset="UTF-8">
    <?php
include 'config/config.php';
require_once __DIR__ . '/config/resort_init.php';
if (function_exists('init_multi_resort_system')) {
    init_multi_resort_system($conn ?? ($mysqli ?? null));
}
?>
<?php

$page_title = "Bondhu Travel | Best Tour Packages in Bangladesh";

$page_description = "Book tours, resorts, boats and travel packages across Bangladesh with Bondhu Travel.";

$page_keywords = "best tour package in bd, bangladesh travel agency, house boat bd";

include 'head.php';

?>


<body>

<?php include 'header.php'; ?>

<div class="hero">

    <!-- VIDEO BACKGROUND -->
    <video autoplay muted loop playsinline class="hero-video">
        <source src="assets/bg-video/index-bg.webm" type="video/webm">
    </video>

    <!-- OVERLAY -->
    <div class="overlay"></div>
    <img src="assets/images/explorer.webp" class="explorer" fetchpriority="high" />

    <h1 class="hero-title"><span class="highlight">“বন্ধু ট্রাভেল”</span> আপনার ভ্রমণের বিশ্বস্ত রাহবার।</h1>
    <p class="hero-sub">রিসোর্ট, হাউসবোট ও ট্রিপ — নির্ভরযোগ্য ট্যুরিজম পার্টনার</p>

    <!-- GLASSMORPHIC SEARCH CARD -->
    <div class="hero-search-card">

        <!-- CATEGORY TABS -->
        <div class="search-tabs">
            <button class="search-tab active" data-tab="resort" type="button">
                <i class="fas fa-umbrella-beach"></i> রিসোর্ট
            </button>
            <button class="search-tab" data-tab="houseboat" type="button">
                <i class="fas fa-ship"></i> হাউসবোট
            </button>
            <button class="search-tab" data-tab="trip" type="button">
                <i class="fas fa-route"></i> ট্রিপ
            </button>
        </div>

        <!-- RESORT FORM -->
        <form class="search-form" id="resortForm" action="resort-list.php" method="GET">
            <div class="search-fields">
                <div class="search-field">
                    <label><i class="fas fa-map-marker-alt"></i> গন্তব্য সিলেক্ট করুন</label>
                    <div class="custom-dropdown" id="resortDropdown">
                        <div class="dropdown-trigger">
                            <span class="dropdown-val"><i class="fa-solid fa-umbrella-beach text-teal"></i> সেন্টমার্টিন দ্বীপ</span>
                            <i class="fas fa-chevron-down dropdown-arrow"></i>
                        </div>
                        <div class="dropdown-menu">
                            <div class="dropdown-item active" data-value="Saint Martin">
                                <div class="item-icon"><i class="fa-solid fa-umbrella-beach text-teal"></i></div>
                                <div class="item-text">
                                    <div class="item-title">সেন্টমার্টিন দ্বীপ (সকল রিসোর্ট)</div>
                                    <div class="item-sub">প্রবাল দ্বীপ ও সমুদ্র সৈকত</div>
                                </div>
                                <i class="fas fa-check item-check"></i>
                            </div>
                        </div>
                        <input type="hidden" name="destination" value="Saint Martin">
                    </div>
                </div>
                <div class="search-field">
                    <label><i class="fas fa-calendar-alt"></i> ভ্রমণের তারিখ (চেক ইন)</label>
                    <div class="input-with-icon">
                        <input type="text" name="start_date" class="search-input date-pick" placeholder="চেক ইন তারিখ নির্বাচন করুন" required readonly>
                        <i class="fas fa-calendar-day input-icon"></i>
                    </div>
                </div>
                <div class="search-field">
                    <label><i class="fas fa-calendar-check"></i> চেক আউট</label>
                    <div class="input-with-icon">
                        <input type="text" name="end_date" class="search-input date-pick" placeholder="চেক আউট তারিখ নির্বাচন করুন" required readonly>
                        <i class="fas fa-calendar-check input-icon"></i>
                    </div>
                </div>
            </div>
            <button type="submit" class="search-btn">
                <i class="fas fa-search"></i> সার্চ করুন
            </button>
        </form>

        <!-- HOUSEBOAT FORM -->
        <form class="search-form hidden" id="houseboatForm" action="boats.php" method="GET">
            <div class="search-fields">
                <div class="search-field">
                    <label><i class="fas fa-map-marker-alt"></i> গন্তব্য সিলেক্ট করুন</label>
                    <div class="custom-dropdown" id="houseboatDropdown">
                        <div class="dropdown-trigger">
                            <span class="dropdown-val"><i class="fas fa-water text-teal"></i> টাঙ্গুয়ার হাওর</span>
                            <i class="fas fa-chevron-down dropdown-arrow"></i>
                        </div>
                        <div class="dropdown-menu">
                            <div class="dropdown-item active" data-value="tanguar_haor">
                                <div class="item-icon">🌊</div>
                                <div class="item-text">
                                    <div class="item-title">টাঙ্গুয়ার হাওর</div>
                                    <div class="item-sub">সুনামগঞ্জ — হাউসবোটের স্বর্গরাজ্য</div>
                                </div>
                                <i class="fas fa-check item-check"></i>
                            </div>
                            <div class="dropdown-item" data-value="padma">
                                <div class="item-icon">⛵</div>
                                <div class="item-text">
                                    <div class="item-title">পদ্মা নদী</div>
                                    <div class="item-sub">শান্ত জলরাশি ও মনোরম রিভার ক্রুজ</div>
                                </div>
                                <i class="fas fa-check item-check"></i>
                            </div>
                        </div>
                        <input type="hidden" name="destination" value="tanguar_haor">
                    </div>
                </div>
                <div class="search-field">
                    <label><i class="fas fa-calendar-alt"></i> ভ্রমণের তারিখ সিলেক্ট করুন</label>
                    <div class="input-with-icon">
                        <input type="text" name="travel_date" class="search-input date-pick" placeholder="তারিখ নির্বাচন করুন" required readonly>
                        <i class="fas fa-calendar-day input-icon"></i>
                    </div>
                </div>
            </div>
            <button type="submit" class="search-btn">
                <i class="fas fa-search"></i> সার্চ করুন
            </button>
        </form>

        <!-- TRIP (swipeable cards) -->
        <div class="search-form hidden" id="tripForm">
            <div class="hero-trip-header">
                <div class="hth-title">
                    <span class="hth-badge"><i class="fas fa-fire"></i> চলমান ট্রিপস</span>
                    <span>আমাদের আসন্ন সকল ট্রিপ প্যাকেজ দেখুন</span>
                </div>
                <a href="trips.php" class="hth-link">সকল ট্রিপ দেখুন <i class="fas fa-arrow-right"></i></a>
            </div>

            <div class="hero-trip-slider-wrap">
                <div class="swiper heroTripSwiper">
                    <div class="swiper-wrapper">
                        <?php
                        $tripQuery = mysqli_query($mysqli, "SELECT * FROM trips ORDER BY trip_date ASC LIMIT 8");
                        while($trip = mysqli_fetch_assoc($tripQuery)){
                            $tid = $trip['id'];
                            $bk = mysqli_fetch_assoc(mysqli_query($mysqli,
                                "SELECT SUM(persons) as total FROM trip_bookings WHERE trip_id='$tid' AND status='Approved'"
                            ));
                            $booked_s = $bk['total'] ?? 0;
                            $avail = $trip['total_seats'] - $booked_s;
                            $imgFile = $trip['image'];
                            if(!empty($imgFile) && file_exists('assets/images/trip/' . $imgFile)) {
                                $imgSrc = 'assets/images/trip/' . $imgFile;
                            } else {
                                $imgSrc = 'assets/images/destination/sreemangal.jpg';
                            }
                        ?>
                        <div class="swiper-slide">
                            <div class="hero-trip-card">
                                <div class="htc-img">
                                    <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($trip['title']); ?>" loading="lazy" decoding="async">
                                </div>
                                <div class="htc-body">
                                    <h4 class="htc-title"><?php echo htmlspecialchars($trip['title']); ?></h4>
                                    <div class="htc-meta">
                                        <span class="meta-item"><i class="far fa-calendar-alt meta-icon"></i> <?php echo date("d M", strtotime($trip['trip_date'])); ?></span>
                                        <span class="meta-item"><i class="far fa-clock meta-icon"></i> <?php echo htmlspecialchars($trip['duration']); ?></span>
                                    </div>
                                    <div class="htc-footer">
                                        <div class="htc-seat <?php echo ($avail <= 0) ? 'full' : (($avail <= 5) ? 'low' : 'available'); ?>">
                                            <span class="seat-dot"></span>
                                            <span class="seat-count">
                                                <?php echo ($avail > 0) ? ($avail . ' Seats Available') : 'Full'; ?>
                                            </span>
                                        </div>
                                        <a href="trip-details.php?id=<?php echo $trip['id']; ?>" class="htc-btn">
                                            View Details <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php } ?>
                    </div>
                </div>

                <!-- ARROW CONTROLS -->
                <button type="button" class="hero-trip-arrow hero-trip-prev" aria-label="Previous trip">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button type="button" class="hero-trip-arrow hero-trip-next" aria-label="Next trip">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>

    </div>

</div>

<section class="about-premium">
    <div class="about-container">

        <!-- LEFT -->
        <div class="about-left reveal-left">
            <span class="tag">Bondhu Travel</span>

            <h2>
                The perfect travel<br>
                place for you & your family
            </h2>

            <p>
                Discover handpicked resorts, curated trips and unforgettable
                experiences designed for comfort, luxury and adventure.
            </p>
            <div class="avatar-group">
    <img src="assets/images/users/u1.webp" loading="lazy" decoding="async">
    <img src="assets/images/users/u2.webp" loading="lazy" decoding="async">
    <img src="assets/images/users/u3.webp" loading="lazy" decoding="async">
    <img src="assets/images/users/u4.webp" loading="lazy" decoding="async">

    <div class="avatar-badge">50+</div>
</div>
            <div class="stats">
                <div class="stat">
    <h3 class="counter" data-target="20000">0</h3>
    <span>Happy Customers</span>
</div>

<div class="stat">
    <h3 class="counter" data-target="5000">0</h3>
    <span>Completed trips</span>
</div>
            </div>
        </div>

        <!-- CENTER IMAGE -->
        <div class="about-center reveal-zoom">
            <div class="image-wrapper">
                <img src="assets/images/sample.webp" loading="lazy" decoding="async" alt="Bondhu Travel">

                <div class="badge">
                    тнР 4.9 Rating
                </div>
            </div>
        </div>

        <!-- RIGHT -->
        <div class="about-right reveal-right">
            <h3>Waiting for adventures?</h3>

            <p>
                From sea to mountains, we design journeys that match your vibe.
                Explore safely, travel smart, and enjoy every moment.
            </p>
            <div class="experience-card">
    <img src="assets/images/medal.webp" loading="lazy" decoding="async">
    <p>We have more than <b>10 years</b> of experience</p>
</div>
            <ul class="features">
    <li>✔️ Special discounts</li>
    <li>✔️ Verified destinations</li>
    <li>✔️ Family friendly trips</li>
    <li>✔️ 24/7 support</li>
</ul>
        </div>

    </div>
</section>



<!-- ============================================
     MUSAFIR THE PHOENIX HOUSE BOAT SHOWCASE
     ============================================ -->
<section class="phoenix-boat-section" id="phoenixBoat">
    <div class="container">

        <!-- SECTION HEADER -->
        <div class="phoenix-head">
            <span class="phoenix-clay-badge">
                <i class="fas fa-ship"></i> MUSAFIR THE PHOENIX HOUSE BOAT
            </span>
            <h2>MUSAFIR THE PHOENIX — <span>টাঙ্গুয়ার হাওরের ভাসমান স্বর্গরাজ্য</span></h2>
            <p>সুনামগঞ্জের নীল জলরাশি আর মেঘালয়ের পাহাড়ের কোল ঘেঁষে এক অপূর্ব রাজকীয় অবকাশ। দেশের অন্যতম সেরা বিলাসবহুল হাউসবোটে কাটুক আপনার ছুটির প্রতিটি মুহূর্ত।</p>
        </div>

        <!-- BOAT SHOWCASE (CLICKABLE TO BOATS.PHP) -->
        <a href="boats.php" class="phoenix-showcase-card" title="Explore Musafir The Phoenix Houseboat on boats.php">
            <div class="psc-grid">
                
                <!-- VISUAL SHOWCASE -->
                <div class="psc-visual">
                    <div class="psc-img-main">
                        <img src="assets/images/boat/promo.png" alt="Musafir The Phoenix Houseboat" loading="lazy" decoding="async">
                        <div class="psc-live-badge">
                            <span class="pulse-dot"></span> Tanguar Haor, Sunamganj
                        </div>
                    </div>
                    <div class="psc-thumbs">
                        <div class="psc-thumb"><img src="assets/images/houseboat-gallery/1.webp" alt="Boat Deck" loading="lazy"></div>
                        <div class="psc-thumb"><img src="assets/images/houseboat-gallery/3.webp" alt="Lounge Area" loading="lazy"></div>
                        <div class="psc-thumb"><img src="assets/images/houseboat-gallery/5.webp" alt="Dining Experience" loading="lazy"></div>
                        <div class="psc-thumb"><img src="assets/images/houseboat-gallery/7.webp" alt="Rooftop View" loading="lazy"></div>
                    </div>
                </div>

                <!-- BOAT DETAILS & FEATURES -->
                <div class="psc-content">
                    <div class="psc-tag-row">
                        <span class="psc-tag"><i class="fas fa-crown"></i> 5-Star Luxury</span>
                        <span class="psc-tag"><i class="fas fa-water"></i> Tanguar Haor & Padma</span>
                        <span class="psc-tag"><i class="fas fa-shield-alt"></i> 100% Safe & Certified</span>
                    </div>

                    <h3>বিলাসবহুল হাউসবোট লাইফস্টাইল ও নান্দনিক ভ্রমণ</h3>
                    <p class="psc-desc">
                        MUSAFIR THE PHOENIX তৈরি হয়েছে আপনার ভ্রমণকে স্মরণীয় করে রাখতে। আধুনিক স্থাপত্য, কাঠের রাজকীয় ফিনিশিং, ৩৬০ ডিগ্রি প্যানোরামিক রুফটপ ভিউ এবং বিশেষজ্ঞ শেফদের তৈরি সুস্বাদু খাবারের সাথে উপভোগ করুন সুরমা ও টাঙ্গুয়ার হাওরের মনোমুগ্ধকর রূপ।
                    </p>

                    <!-- CLAY FEATURES GRID -->
                    <div class="psc-features-grid">
                        <div class="psc-feat-clay">
                            <div class="feat-icon">❄️</div>
                            <div class="feat-info">
                                <strong>সেন্ট্রাল এসি সুবিধা</strong>
                                <span>রুমে আরামদায়ক তাপমাত্রা নিয়ন্ত্রণ</span>
                            </div>
                        </div>
                        <div class="psc-feat-clay">
                            <div class="feat-icon">🍽️</div>
                            <div class="feat-info">
                                <strong>অভিজাত বুফে ক্যাফে</strong>
                                <span>হাওরের ঐতিহ্যবাহী তাজা মাছ ও বারবিকিউ</span>
                            </div>
                        </div>
                        <div class="psc-feat-clay">
                            <div class="feat-icon">🌅</div>
                            <div class="feat-info">
                                <strong>৩৬০° রুফটপ লাউঞ্জ</strong>
                                <span>খোলামেলা ডেক থেকে পাহাড় ও মেঘের মায়াবী দৃশ্য</span>
                            </div>
                        </div>
                        <div class="psc-feat-clay">
                            <div class="feat-icon">🚿</div>
                            <div class="feat-info">
                                <strong>প্রিমিয়াম অ্যাটাচড ওয়াশরুম</strong>
                                <span>আধুনিক স্যানিটারি ফিটিংস ও সার্বক্ষণিক পানি</span>
                            </div>
                        </div>
                        <div class="psc-feat-clay">
                            <div class="feat-icon">⚡</div>
                            <div class="feat-info">
                                <strong>২৪/৭ বিদ্যুৎ ব্যবস্থা</strong>
                                <span>শব্দহীন নিরবচ্ছিন্ন বিদ্যুৎ ব্যাকআপ</span>
                            </div>
                        </div>
                        <div class="psc-feat-clay">
                            <div class="feat-icon">🦺</div>
                            <div class="feat-info">
                                <strong>আন্তর্জাতিক নিরাপত্তা</strong>
                                <span>লাইফ জ্যাকেট, ফায়ার সেফটি ও দক্ষ ক্রু টিম</span>
                            </div>
                        </div>
                    </div>

                    <!-- SHOWCASE CTA -->
                    <div class="psc-cta-strip">
                        <span>হাউসবোটের পূর্ণাঙ্গ বিবরণ ও বিস্তারিত গ্যালারি দেখতে ক্লিক করুন</span>
                        <span class="psc-btn-arrow"><i class="fas fa-arrow-right"></i></span>
                    </div>
                </div>

            </div>
        </a>

        <!-- 5 ROOMS SECTION WITH CLAYMORPHISM -->
        <div class="phoenix-rooms-wrap">
            <div class="rooms-subhead">
                <span class="rooms-sub-badge"><i class="fas fa-bed"></i> LUXURY CABINS</span>
                <h3>MUSAFIR THE PHOENIX-এর প্রিমিয়াম কেবিনসমূহ</h3>
                <p>আপনার ও পরিবারের আরামদায়ক অবকাশের জন্য বিশেষায়িত ক্যাবিনের বিস্তারিত নিচে দেওয়া হলো:</p>
            </div>

            <div class="clay-rooms-grid">
                <?php
                $boatRoomsRes = mysqli_query($mysqli, "SELECT * FROM boat_rooms ORDER BY room_no ASC LIMIT 5");
                if ($boatRoomsRes && mysqli_num_rows($boatRoomsRes) > 0) {
                    while($r = mysqli_fetch_assoc($boatRoomsRes)) {
                        $rNo = (int)$r['room_no'];
                        $rName = htmlspecialchars($r['room_name']);
                        $rType = htmlspecialchars($r['type'] ?? 'Deluxe Cabin');
                        $rWash = htmlspecialchars($r['washroom'] ?? 'Attached');
                        $rPerson = (int)($r['max_person'] ?? 2);
                        $rPrice = (int)$r['price'];
                        $rNonAc = (int)($r['non_ac_price'] ?? 0);
                        $rImg = htmlspecialchars($r['image']);
                ?>
                <div class="clay-room-card">
                    <!-- ROOM IMAGE -->
                    <div class="crc-img-wrap">
                        <img src="assets/images/rooms/<?php echo $rImg; ?>" alt="<?php echo $rName; ?>" loading="lazy" decoding="async">
                        <span class="crc-badge-pill">কেবিন #<?php echo $rNo; ?> • <?php echo $rType; ?></span>
                    </div>

                    <!-- ROOM BODY -->
                    <div class="crc-body">
                        <h4 class="crc-title"><?php echo $rName; ?></h4>
                        
                        <div class="crc-specs">
                            <span class="crc-spec-pill"><i class="fas fa-user-friends"></i> সর্বোচ্চ <?php echo $rPerson; ?> জন</span>
                            <span class="crc-spec-pill"><i class="fas fa-bath"></i> <?php echo $rWash; ?> ওয়াশরুম</span>
                            <span class="crc-spec-pill"><i class="fas fa-snowflake"></i> ফুল এসি</span>
                        </div>

                        <!-- PRICE DISPLAY -->
                        <div class="crc-price-box">
                            <div class="crc-price-row">
                                <span class="lbl"><i class="fas fa-wind"></i> এসি প্যাকেজ:</span>
                                <span class="val ac-val">৳ <?php echo number_format($rPrice); ?></span>
                            </div>
                            <?php if ($rNonAc > 0): ?>
                            <div class="crc-price-row non-ac">
                                <span class="lbl"><i class="fas fa-sun"></i> নন-এসি:</span>
                                <span class="val non-val">৳ <?php echo number_format($rNonAc); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- ACTION BUTTON -->
                        <a href="boats.php" class="crc-book-btn">
                            বুকিং করুন <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                <?php 
                    }
                }
                ?>
            </div>

            <!-- VIEW MORE BUTTON -->
            <div class="phoenix-view-more-wrap">
                <a href="boats.php" class="clay-master-btn">
                    <span class="cmb-icon"><i class="fas fa-sailboat"></i></span>
                    <span class="cmb-text">সকল কেবিন দেখুন ও হাউসবোট বুক করুন (View All Rooms & Book Now)</span>
                    <span class="cmb-arrow"><i class="fas fa-chevron-right"></i></span>
                </a>
            </div>

        </div>

    </div>
</section>

<!-- ============================================
     CLAYMORPHISM & MUSAFIR BOAT STYLES
     ============================================ -->
<style>
/* Section Base */
.phoenix-boat-section {
    padding: 90px 0 100px;
    background: linear-gradient(180deg, #eef4fb 0%, #e2ecf7 50%, #d8e5f3 100%);
    position: relative;
    overflow: hidden;
}

.phoenix-boat-section::before {
    content: '';
    position: absolute;
    top: -150px;
    right: -100px;
    width: 450px;
    height: 450px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(14, 165, 233, 0.15) 0%, rgba(255,255,255,0) 70%);
    pointer-events: none;
}

.phoenix-boat-section::after {
    content: '';
    position: absolute;
    bottom: -150px;
    left: -100px;
    width: 500px;
    height: 500px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(2, 132, 199, 0.12) 0%, rgba(255,255,255,0) 70%);
    pointer-events: none;
}

/* Head */
.phoenix-head {
    text-align: center;
    max-width: 780px;
    margin: 0 auto 46px;
    font-family: 'Hind Siliguri', sans-serif;
}

.phoenix-clay-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 20px;
    border-radius: 50px;
    background: #e8f1fb;
    color: #0284c7;
    font-family: 'Poppins', sans-serif;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 1px;
    box-shadow: 
        6px 6px 14px rgba(166, 180, 200, 0.5),
        -6px -6px 14px rgba(255, 255, 255, 0.95),
        inset 1px 1px 2px rgba(255, 255, 255, 0.8);
    margin-bottom: 16px;
    border: 1px solid rgba(255, 255, 255, 0.8);
}

.phoenix-head h2 {
    font-size: 38px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.3;
    margin-bottom: 14px;
}

.phoenix-head h2 span {
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.phoenix-head p {
    font-size: 16px;
    color: #475569;
    line-height: 1.65;
}

/* Main Showcase Card (Claymorphic) */
.phoenix-showcase-card {
    display: block;
    text-decoration: none;
    background: #e9f1fb;
    border-radius: 32px;
    padding: 32px;
    margin-bottom: 60px;
    border: 2px solid rgba(255, 255, 255, 0.9);
    box-shadow:
        16px 16px 36px rgba(166, 180, 200, 0.6),
        -16px -16px 36px rgba(255, 255, 255, 0.95),
        inset 2px 2px 4px rgba(255, 255, 255, 0.6),
        inset -2px -2px 4px rgba(166, 180, 200, 0.15);
    transition: all 0.4s cubic-bezier(0.2, 0.8, 0.2, 1);
    color: inherit;
    position: relative;
    cursor: pointer;
}

.phoenix-showcase-card:hover {
    transform: translateY(-6px);
    box-shadow:
        22px 22px 48px rgba(166, 180, 200, 0.75),
        -20px -20px 48px rgba(255, 255, 255, 1),
        inset 2px 2px 5px rgba(255, 255, 255, 0.8);
}

.psc-grid {
    display: grid;
    grid-template-columns: 1fr 1.25fr;
    gap: 36px;
    align-items: center;
}

/* Showcase Visual */
.psc-visual {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.psc-img-main {
    position: relative;
    border-radius: 24px;
    overflow: hidden;
    height: 300px;
    background: #cbd5e1;
    box-shadow:
        8px 8px 20px rgba(166, 180, 200, 0.5),
        -6px -6px 16px rgba(255, 255, 255, 0.9);
}

.psc-img-main img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s ease;
}

.phoenix-showcase-card:hover .psc-img-main img {
    transform: scale(1.05);
}

.psc-live-badge {
    position: absolute;
    bottom: 14px;
    left: 14px;
    background: rgba(15, 23, 42, 0.85);
    backdrop-filter: blur(10px);
    color: #ffffff;
    font-family: 'Poppins', sans-serif;
    font-size: 12px;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 50px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.pulse-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #22c55e;
    box-shadow: 0 0 8px #22c55e;
}

.psc-thumbs {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
}

.psc-thumb {
    border-radius: 14px;
    overflow: hidden;
    height: 70px;
    box-shadow:
        4px 4px 10px rgba(166, 180, 200, 0.4),
        -4px -4px 10px rgba(255, 255, 255, 0.9);
}

.psc-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.psc-thumb:hover img {
    transform: scale(1.15);
}

/* Showcase Content */
.psc-content {
    font-family: 'Hind Siliguri', sans-serif;
}

.psc-tag-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 14px;
}

.psc-tag {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #e2edfa;
    color: #0369a1;
    font-family: 'Poppins', sans-serif;
    font-size: 11.5px;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 20px;
    box-shadow:
        3px 3px 8px rgba(166, 180, 200, 0.4),
        -3px -3px 8px rgba(255, 255, 255, 0.9);
}

.psc-content h3 {
    font-size: 26px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.35;
    margin-bottom: 12px;
}

.psc-desc {
    font-size: 15px;
    color: #475569;
    line-height: 1.6;
    margin-bottom: 22px;
}

/* Clay Feature Pills */
.psc-features-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin-bottom: 24px;
}

.psc-feat-clay {
    display: flex;
    align-items: center;
    gap: 12px;
    background: #e6f0fa;
    padding: 10px 14px;
    border-radius: 18px;
    border: 1px solid rgba(255, 255, 255, 0.85);
    box-shadow:
        5px 5px 12px rgba(166, 180, 200, 0.4),
        -5px -5px 12px rgba(255, 255, 255, 0.9),
        inset 1px 1px 2px rgba(255, 255, 255, 0.6);
    transition: transform 0.25s ease;
}

.phoenix-showcase-card:hover .psc-feat-clay:hover {
    transform: translateY(-2px);
    background: #def0ff;
}

.feat-icon {
    font-size: 20px;
    flex-shrink: 0;
}

.feat-info {
    display: flex;
    flex-direction: column;
}

.feat-info strong {
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.2;
}

.feat-info span {
    font-size: 11px;
    color: #64748b;
    margin-top: 2px;
}

/* CTA Strip */
.psc-cta-strip {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    color: #ffffff;
    padding: 14px 22px;
    border-radius: 20px;
    font-weight: 700;
    font-size: 14.5px;
    box-shadow:
        0 10px 24px rgba(2, 132, 199, 0.35),
        inset 1px 1px 2px rgba(255, 255, 255, 0.3);
    transition: all 0.3s ease;
}

.phoenix-showcase-card:hover .psc-cta-strip {
    background: linear-gradient(135deg, #0369a1 0%, #0284c7 100%);
    box-shadow: 0 14px 30px rgba(2, 132, 199, 0.5);
}

.psc-btn-arrow {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    transition: transform 0.3s ease;
}

.phoenix-showcase-card:hover .psc-btn-arrow {
    transform: translateX(4px);
    background: #ffffff;
    color: #0284c7;
}

/* 5 ROOMS SECTION */
.phoenix-rooms-wrap {
    margin-top: 40px;
}

.rooms-subhead {
    text-align: center;
    max-width: 650px;
    margin: 0 auto 36px;
    font-family: 'Hind Siliguri', sans-serif;
}

.rooms-sub-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 16px;
    border-radius: 50px;
    background: #e2edfa;
    color: #0284c7;
    font-family: 'Poppins', sans-serif;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.8px;
    margin-bottom: 10px;
    box-shadow:
        4px 4px 10px rgba(166, 180, 200, 0.4),
        -4px -4px 10px rgba(255, 255, 255, 0.9);
}

.rooms-subhead h3 {
    font-size: 28px;
    font-weight: 800;
    color: #0f172a;
    margin-bottom: 8px;
}

.rooms-subhead p {
    font-size: 15px;
    color: #475569;
}

/* CLAY ROOMS 5-GRID */
.clay-rooms-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 20px;
    margin-bottom: 46px;
}

/* Claymorphic Room Card */
.clay-room-card {
    background: #eaf1fa;
    border-radius: 26px;
    padding: 14px;
    display: flex;
    flex-direction: column;
    border: 2px solid rgba(255, 255, 255, 0.9);
    box-shadow:
        10px 10px 24px rgba(166, 180, 200, 0.55),
        -10px -10px 24px rgba(255, 255, 255, 0.95),
        inset 1px 1px 3px rgba(255, 255, 255, 0.8),
        inset -1px -1px 3px rgba(166, 180, 200, 0.1);
    transition: all 0.35s cubic-bezier(0.2, 0.8, 0.2, 1);
    position: relative;
}

.clay-room-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow:
        16px 16px 36px rgba(166, 180, 200, 0.7),
        -14px -14px 36px rgba(255, 255, 255, 1),
        inset 2px 2px 4px rgba(255, 255, 255, 0.9);
}

.crc-img-wrap {
    position: relative;
    border-radius: 20px;
    overflow: hidden;
    height: 165px;
    background: #cbd5e1;
    box-shadow:
        5px 5px 12px rgba(166, 180, 200, 0.45),
        -4px -4px 10px rgba(255, 255, 255, 0.9);
}

.crc-img-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.5s ease;
}

.clay-room-card:hover .crc-img-wrap img {
    transform: scale(1.08);
}

.crc-badge-pill {
    position: absolute;
    top: 10px;
    left: 10px;
    background: rgba(15, 23, 42, 0.85);
    backdrop-filter: blur(8px);
    color: #ffffff;
    font-family: 'Hind Siliguri', sans-serif;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 50px;
}

/* Card Body */
.crc-body {
    padding: 14px 6px 6px;
    display: flex;
    flex-direction: column;
    flex: 1;
    font-family: 'Hind Siliguri', sans-serif;
}

.crc-title {
    font-size: 20px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 10px 0;
    text-align: center;
}

.crc-specs {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 14px;
}

.crc-spec-pill {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    background: #e2edfa;
    padding: 5px 10px;
    border-radius: 12px;
    box-shadow:
        2px 2px 6px rgba(166, 180, 200, 0.3),
        -2px -2px 6px rgba(255, 255, 255, 0.8);
}

.crc-spec-pill i {
    color: #0284c7;
    font-size: 11px;
}

/* Price Box */
.crc-price-box {
    margin-top: auto;
    background: #e3effa;
    padding: 10px 12px;
    border-radius: 16px;
    margin-bottom: 12px;
    box-shadow:
        inset 2px 2px 5px rgba(166, 180, 200, 0.35),
        inset -2px -2px 5px rgba(255, 255, 255, 0.8);
}

.crc-price-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    font-weight: 600;
    color: #334155;
}

.crc-price-row.non-ac {
    margin-top: 4px;
    opacity: 0.85;
}

.crc-price-row .ac-val {
    color: #0284c7;
    font-weight: 800;
    font-size: 15px;
}

.crc-price-row .non-val {
    color: #ea580c;
    font-weight: 700;
    font-size: 13px;
}

/* Clay Room Book Button */
.crc-book-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    color: #ffffff;
    font-size: 13.5px;
    font-weight: 700;
    padding: 10px 14px;
    border-radius: 16px;
    text-decoration: none;
    box-shadow:
        4px 4px 12px rgba(2, 132, 199, 0.35),
        -2px -2px 8px rgba(255, 255, 255, 0.5),
        inset 1px 1px 2px rgba(255, 255, 255, 0.4);
    transition: all 0.25s ease;
}

.crc-book-btn:hover {
    background: linear-gradient(135deg, #0369a1 0%, #0284c7 100%);
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(2, 132, 199, 0.45);
}

.crc-book-btn i {
    font-size: 11px;
    transition: transform 0.2s ease;
}

.crc-book-btn:hover i {
    transform: translateX(3px);
}

/* Big Clay View More Master Button */
.phoenix-view-more-wrap {
    text-align: center;
    margin-top: 15px;
}

.clay-master-btn {
    display: inline-flex;
    align-items: center;
    gap: 16px;
    padding: 16px 36px;
    border-radius: 60px;
    background: #eaf1fa;
    border: 2px solid rgba(255, 255, 255, 0.95);
    text-decoration: none;
    box-shadow:
        12px 12px 28px rgba(166, 180, 200, 0.6),
        -12px -12px 28px rgba(255, 255, 255, 1),
        inset 2px 2px 4px rgba(255, 255, 255, 0.8),
        inset -2px -2px 4px rgba(166, 180, 200, 0.1);
    transition: all 0.35s cubic-bezier(0.2, 0.8, 0.2, 1);
    cursor: pointer;
}

.clay-master-btn:hover {
    transform: translateY(-4px) scale(1.02);
    box-shadow:
        16px 16px 36px rgba(166, 180, 200, 0.75),
        -16px -16px 36px rgba(255, 255, 255, 1);
}

.cmb-icon {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    box-shadow: 0 4px 12px rgba(2, 132, 199, 0.4);
}

.cmb-text {
    font-family: 'Hind Siliguri', 'Poppins', sans-serif;
    font-size: 17px;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.2px;
}

.cmb-arrow {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #e2edfa;
    color: #0284c7;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    box-shadow:
        3px 3px 8px rgba(166, 180, 200, 0.4),
        -3px -3px 8px rgba(255, 255, 255, 0.9);
    transition: transform 0.3s ease;
}

.clay-master-btn:hover .cmb-arrow {
    transform: translateX(4px);
    background: #0284c7;
    color: #ffffff;
}

/* RESPONSIVENESS */
@media (max-width: 1200px) {
    .clay-rooms-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 991px) {
    .psc-grid {
        grid-template-columns: 1fr;
        gap: 24px;
    }
    .clay-rooms-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .phoenix-head h2 {
        font-size: 30px;
    }
}

@media (max-width: 640px) {
    .phoenix-boat-section {
        padding: 60px 0 70px;
    }
    .phoenix-showcase-card {
        padding: 20px 16px;
        border-radius: 24px;
    }
    .psc-img-main {
        height: 220px;
    }
    .psc-thumbs {
        grid-template-columns: repeat(4, 1fr);
    }
    .psc-thumb {
        height: 55px;
    }
    .psc-features-grid {
        grid-template-columns: 1fr;
    }
    .clay-rooms-grid {
        grid-template-columns: 1fr;
    }
    .clay-master-btn {
        flex-direction: column;
        padding: 16px 20px;
        text-align: center;
        gap: 10px;
    }
    .phoenix-head h2 {
        font-size: 24px;
    }
    .phoenix-head p {
        font-size: 14px;
    }
}
</style>
<!-- BEACH BINDHU ECO RESORT -->

<!-- BEACH BINDHU ECO RESORT -->

<section class="beachbindu-section" id="saintmartinResort">

    <!-- ATMOSPHERIC BACKGROUND GLOW -->
    <div class="bb-glow bb-glow-1"></div>
    <div class="bb-glow bb-glow-2"></div>
    <div class="bb-glow bb-glow-3"></div>

    <div class="container bb-container">

        <!-- HEADER -->
        <div class="beachbindu-head reveal-bb">

            <div class="bb-badge-wrap">
                <span class="bb-tag">
                    <span class="bb-tag-dot"></span>
                    Saintmartin Island • Premium Eco Resort
                </span>
            </div>

            <h2>
                সেন্টমার্টিন বিচ বিন্দু <span>ইকো রিসোর্ট</span>
            </h2>

            <p>
                সেন্টমার্টিন দ্বীপের সেরা বিচফ্রন্ট লোকেশনে সাগরের গর্জন, নারিকেল কুঞ্জের স্নিগ্ধ ছায়া, 
                বিলাসবহুল কটেজ ও অবিস্মরণীয় আতিথেয়তায় কাটুক আপনার ছুটির প্রতিটি মুহূর্ত।
            </p>

            <!-- Feature Highlights -->
            <div class="bb-highlights">
                <span class="bb-pill"><i class="fa-solid fa-umbrella-beach"></i> ১০০% বিচফ্রন্ট লোকেশন</span>
                <span class="bb-pill"><i class="fa-solid fa-bolt"></i> ২৪/৭ নিরবচ্ছিন্ন বিদ্যুৎ ব্যবস্থা</span>
                <span class="bb-pill"><i class="fa-solid fa-utensils"></i> লাইভ বারবিকিউ ও টাটকা সি-ফুড</span>
                <span class="bb-pill"><i class="fa-solid fa-wifi"></i> ফ্রি হাই-স্পিড ওয়াইফাই</span>
                <span class="bb-pill"><i class="fa-solid fa-shield-halved"></i> শতভাগ নিরাপদ ও ফ্যামিলি ফ্রেন্ডলি</span>
            </div>

        </div>

        <!-- 3D COVERFLOW SLIDER -->
        <div class="resort-coverflow-wrapper">

            <div class="swiper resortCoverflowSwiper">
                <div class="swiper-wrapper">

                    <!-- Slide 1 -->
                    <div class="swiper-slide bb-coverflow-slide">
                        <div class="bb-card-inner">
                            <img src="assets/images/beach-bindu/1.jpeg" alt="বিচফ্রন্ট প্রিমিয়াম কটেজ" loading="lazy" decoding="async">
                            <div class="bb-card-overlay">
                                <div class="bb-card-top">
                                    <span class="bb-card-chip">🌊 বিচফ্রন্ট ভিউ</span>
                                    <span class="bb-card-star"><i class="fa-solid fa-star"></i> 4.9</span>
                                </div>
                                <div class="bb-card-bottom">
                                    <h3 class="bb-card-title">বিচফ্রন্ট প্রিমিয়াম কটেজ</h3>
                                    <p class="bb-card-desc">সরাসরি সাগরের মুখোমুখি বারান্দা ও শান্ত জলরাশির স্নিগ্ধ গর্জন</p>
                                    <div class="bb-card-features">
                                        <span>প্রাইভেট টেরেস</span>
                                        <span>কিং সাইজ বেড</span>
                                    </div>
                                    <div class="bb-card-action">
                                        <span class="bb-card-btn">বুকিং ও রুমসমূহ <i class="fa-solid fa-arrow-right"></i></span>
                                    </div>
                                </div>
                            </div>
                            <a href="resort-details.php?destination=Saint+Martin" class="bb-card-link-full" aria-label="বিচফ্রন্ট প্রিমিয়াম কটেজ"></a>
                        </div>
                    </div>

                    <!-- Slide 2 -->
                    <div class="swiper-slide bb-coverflow-slide">
                        <div class="bb-card-inner">
                            <img src="assets/images/beach-bindu/2.jpeg" alt="সানসেট ভিউ লাউঞ্জ" loading="lazy" decoding="async">
                            <div class="bb-card-overlay">
                                <div class="bb-card-top">
                                    <span class="bb-card-chip">🌅 সানসেট লাউঞ্জ</span>
                                    <span class="bb-card-star"><i class="fa-solid fa-star"></i> 5.0</span>
                                </div>
                                <div class="bb-card-bottom">
                                    <h3 class="bb-card-title">সানসেট ভিউ লাউঞ্জ</h3>
                                    <p class="bb-card-desc">সোনালী বিকেলে প্রবাল দ্বীপের দিগন্তজোড়া সূর্যাস্তের রূপালী আভা</p>
                                    <div class="bb-card-features">
                                        <span>সানসেট ডেক</span>
                                        <span>রিলাক্সিং সিটিং</span>
                                    </div>
                                    <div class="bb-card-action">
                                        <span class="bb-card-btn">বুকিং ও রুমসমূহ <i class="fa-solid fa-arrow-right"></i></span>
                                    </div>
                                </div>
                            </div>
                            <a href="resort-details.php?destination=Saint+Martin" class="bb-card-link-full" aria-label="সানসেট ভিউ লাউঞ্জ"></a>
                        </div>
                    </div>

                    <!-- Slide 3 -->
                    <div class="swiper-slide bb-coverflow-slide">
                        <div class="bb-card-inner">
                            <img src="assets/images/beach-bindu/3.jpeg" alt="নারিকেল বীথি ইকো কর্নার" loading="lazy" decoding="async">
                            <div class="bb-card-overlay">
                                <div class="bb-card-top">
                                    <span class="bb-card-chip">🌴 ইকো অ্যাম্বিয়েন্স</span>
                                    <span class="bb-card-star"><i class="fa-solid fa-star"></i> 4.8</span>
                                </div>
                                <div class="bb-card-bottom">
                                    <h3 class="bb-card-title">নারিকেল বীথি ইকো কর্নার</h3>
                                    <p class="bb-card-desc">সবুজ নারিকেল কুঞ্জ ও ছায়াশীতল স্নিগ্ধ প্রকৃতির এক মায়াবী মেলবন্ধন</p>
                                    <div class="bb-card-features">
                                        <span>প্রাকৃতিক বাতাস</span>
                                        <span>ফটোসেশন স্পট</span>
                                    </div>
                                    <div class="bb-card-action">
                                        <span class="bb-card-btn">বুকিং ও রুমসমূহ <i class="fa-solid fa-arrow-right"></i></span>
                                    </div>
                                </div>
                            </div>
                            <a href="resort-details.php?destination=Saint+Martin" class="bb-card-link-full" aria-label="নারিকেল বীথি ইকো কর্নার"></a>
                        </div>
                    </div>

                    <!-- Slide 4 -->
                    <div class="swiper-slide bb-coverflow-slide">
                        <div class="bb-card-inner">
                            <img src="assets/images/beach-bindu/4.jpeg" alt="লাক্সারি কাপল ও ফ্যামিলি স্যুট" loading="lazy" decoding="async">
                            <div class="bb-card-overlay">
                                <div class="bb-card-top">
                                    <span class="bb-card-chip">🛏️ ডিলাক্স স্যুট</span>
                                    <span class="bb-card-star"><i class="fa-solid fa-star"></i> 4.9</span>
                                </div>
                                <div class="bb-card-bottom">
                                    <h3 class="bb-card-title">লাক্সারি ফ্যামিলি স্যুট</h3>
                                    <p class="bb-card-desc">প্রিমিয়াম ইন্টেরিয়র, নরম বেডিং ও আধুনিক সব সুযোগ-সুবিধার সমাহার</p>
                                    <div class="bb-card-features">
                                        <span>অ্যাটাচড বাথ</span>
                                        <span>২৪/৭ বিদ্যুৎ</span>
                                    </div>
                                    <div class="bb-card-action">
                                        <span class="bb-card-btn">বুকিং ও রুমসমূহ <i class="fa-solid fa-arrow-right"></i></span>
                                    </div>
                                </div>
                            </div>
                            <a href="resort-details.php?destination=Saint+Martin" class="bb-card-link-full" aria-label="লাক্সারি ফ্যামিলি স্যুট"></a>
                        </div>
                    </div>

                    <!-- Slide 5 -->
                    <div class="swiper-slide bb-coverflow-slide">
                        <div class="bb-card-inner">
                            <img src="assets/images/beach-bindu/5.jpeg" alt="ওপেন এয়ার বিচ ডাইনিং" loading="lazy" decoding="async">
                            <div class="bb-card-overlay">
                                <div class="bb-card-top">
                                    <span class="bb-card-chip">🦞 সি-ফুড ডাইনিং</span>
                                    <span class="bb-card-star"><i class="fa-solid fa-star"></i> 4.9</span>
                                </div>
                                <div class="bb-card-bottom">
                                    <h3 class="bb-card-title">ওপেন এয়ার বিচ রেস্তোরাঁ</h3>
                                    <p class="bb-card-desc">সেন্টমার্টিনের টাটকা সামুদ্রিক কোরাল, রূপচাঁদা ও লাইভ সি-ফুড গ্রিল</p>
                                    <div class="bb-card-features">
                                        <span>তাজা সি-ফুড</span>
                                        <span>বিচ ডাইনিং</span>
                                    </div>
                                    <div class="bb-card-action">
                                        <span class="bb-card-btn">বুকিং ও রুমসমূহ <i class="fa-solid fa-arrow-right"></i></span>
                                    </div>
                                </div>
                            </div>
                            <a href="resort-details.php?destination=Saint+Martin" class="bb-card-link-full" aria-label="ওপেন এয়ার বিচ রেস্তোরাঁ"></a>
                        </div>
                    </div>

                    <!-- Slide 6 -->
                    <div class="swiper-slide bb-coverflow-slide">
                        <div class="bb-card-inner">
                            <img src="assets/images/beach-bindu/6.jpeg" alt="বিচ ক্যাম্পফায়ার ও বারবিকিউ" loading="lazy" decoding="async">
                            <div class="bb-card-overlay">
                                <div class="bb-card-top">
                                    <span class="bb-card-chip">🔥 নাইট বারবিকিউ</span>
                                    <span class="bb-card-star"><i class="fa-solid fa-star"></i> 5.0</span>
                                </div>
                                <div class="bb-card-bottom">
                                    <h3 class="bb-card-title">ক্যাম্পফায়ার ও বারবিকিউ</h3>
                                    <p class="bb-card-desc">সাগরতীরে ঝাউবীথির পাশে বারবিকিউ ও বন্ধুদের সাথে জমজমাট আড্ডা</p>
                                    <div class="bb-card-features">
                                        <span>লাইভ বারবিকিউ</span>
                                        <span>মিউজিক আড্ডা</span>
                                    </div>
                                    <div class="bb-card-action">
                                        <span class="bb-card-btn">বুকিং ও রুমসমূহ <i class="fa-solid fa-arrow-right"></i></span>
                                    </div>
                                </div>
                            </div>
                            <a href="resort-details.php?destination=Saint+Martin" class="bb-card-link-full" aria-label="ক্যাম্পফায়ার ও বারবিকিউ"></a>
                        </div>
                    </div>

                    <!-- Slide 7 -->
                    <div class="swiper-slide bb-coverflow-slide">
                        <div class="bb-card-inner">
                            <img src="assets/images/beach-bindu/7.jpeg" alt="সরাসরি সাগরে হাঁটার পথ" loading="lazy" decoding="async">
                            <div class="bb-card-overlay">
                                <div class="bb-card-top">
                                    <span class="bb-card-chip">🌊 প্রাইভেট বিচ এক্সেস</span>
                                    <span class="bb-card-star"><i class="fa-solid fa-star"></i> 4.8</span>
                                </div>
                                <div class="bb-card-bottom">
                                    <h3 class="bb-card-title">প্রাইভেট বিচ ওয়াকওয়ে</h3>
                                    <p class="bb-card-desc">কটেজ থেকে বেরোলেই পায়ের নিচে নরম বালুকাবেলা ও নীল জলতরঙ্গ</p>
                                    <div class="bb-card-features">
                                        <span>১০০% বিচফ্রন্ট</span>
                                        <span>সার্বক্ষণিক গার্ড</span>
                                    </div>
                                    <div class="bb-card-action">
                                        <span class="bb-card-btn">বুকিং ও রুমসমূহ <i class="fa-solid fa-arrow-right"></i></span>
                                    </div>
                                </div>
                            </div>
                            <a href="resort-details.php?destination=Saint+Martin" class="bb-card-link-full" aria-label="প্রাইভেট বিচ ওয়াকওয়ে"></a>
                        </div>
                    </div>

                    <!-- Slide 8 -->
                    <div class="swiper-slide bb-coverflow-slide">
                        <div class="bb-card-inner">
                            <img src="assets/images/beach-bindu/8.jpeg" alt="সানবেড ও রিল্যাক্সেশন ডেক" loading="lazy" decoding="async">
                            <div class="bb-card-overlay">
                                <div class="bb-card-top">
                                    <span class="bb-card-chip">✨ প্যানোরামিক লাউঞ্জ</span>
                                    <span class="bb-card-star"><i class="fa-solid fa-star"></i> 4.9</span>
                                </div>
                                <div class="bb-card-bottom">
                                    <h3 class="bb-card-title">সানবেড ও রিল্যাক্স ডেক</h3>
                                    <p class="bb-card-desc">বিচ ছাতার নিচে শুয়ে বই পড়া অথবা সমুদ্রে অবগাহন করার পরম প্রশান্তি</p>
                                    <div class="bb-card-features">
                                        <span>সানবেড সুবিধা</span>
                                        <span>কোল্ড বেভারেজ</span>
                                    </div>
                                    <div class="bb-card-action">
                                        <span class="bb-card-btn">বুকিং ও রুমসমূহ <i class="fa-solid fa-arrow-right"></i></span>
                                    </div>
                                </div>
                            </div>
                            <a href="resort-details.php?destination=Saint+Martin" class="bb-card-link-full" aria-label="সানবেড ও রিল্যাক্স ডেক"></a>
                        </div>
                    </div>

                    <!-- Slide 9 -->
                    <div class="swiper-slide bb-coverflow-slide">
                        <div class="bb-card-inner">
                            <img src="assets/images/beach-bindu/9.jpeg" alt="ইকো লন ও ট্রপিক্যাল গার্ডেন" loading="lazy" decoding="async">
                            <div class="bb-card-overlay">
                                <div class="bb-card-top">
                                    <span class="bb-card-chip">🌿 গ্রিন গার্ডেন এরিয়া</span>
                                    <span class="bb-card-star"><i class="fa-solid fa-star"></i> 4.9</span>
                                </div>
                                <div class="bb-card-bottom">
                                    <h3 class="bb-card-title">ইকো ট্রপিক্যাল গার্ডেন</h3>
                                    <p class="bb-card-desc">শিশুদের খেলার জায়গা এবং পারিবারিক আড্ডার জন্য সুবিন্যস্ত সবুজ প্রাঙ্গণ</p>
                                    <div class="bb-card-features">
                                        <span>কিডস ফ্রেন্ডলি</span>
                                        <span>ওপেন লন</span>
                                    </div>
                                    <div class="bb-card-action">
                                        <span class="bb-card-btn">বুকিং ও রুমসমূহ <i class="fa-solid fa-arrow-right"></i></span>
                                    </div>
                                </div>
                            </div>
                            <a href="resort-details.php?destination=Saint+Martin" class="bb-card-link-full" aria-label="ইকো ট্রপিক্যাল গার্ডেন"></a>
                        </div>
                    </div>

                    <!-- Slide 10 -->
                    <div class="swiper-slide bb-coverflow-slide">
                        <div class="bb-card-inner">
                            <img src="assets/images/beach-bindu/10.jpeg" alt="সেন্টমার্টিনের মায়াবী রাত" loading="lazy" decoding="async">
                            <div class="bb-card-overlay">
                                <div class="bb-card-top">
                                    <span class="bb-card-chip">🌌 স্টারগেজিং ও নাইট ভিউ</span>
                                    <span class="bb-card-star"><i class="fa-solid fa-star"></i> 5.0</span>
                                </div>
                                <div class="bb-card-bottom">
                                    <h3 class="bb-card-title">নির্জন দ্বীপের মায়াবী রাত</h3>
                                    <p class="bb-card-desc">শব্দহীন নির্জনতায় রূপালী চাঁদের আলো ও আকাশভরা তারার মেলা উপভোগ করুন</p>
                                    <div class="bb-card-features">
                                        <span>নাইট বিচ ভিউ</span>
                                        <span>শান্ত পরিবেশ</span>
                                    </div>
                                    <div class="bb-card-action">
                                        <span class="bb-card-btn">বুকিং ও রুমসমূহ <i class="fa-solid fa-arrow-right"></i></span>
                                    </div>
                                </div>
                            </div>
                            <a href="resort-details.php?destination=Saint+Martin" class="bb-card-link-full" aria-label="নির্জন দ্বীপের মায়াবী রাত"></a>
                        </div>
                    </div>

                </div>

                <!-- Circular Navigation Arrows -->
                <button type="button" class="resort-nav-btn resort-nav-prev" aria-label="Previous Slide">
                    <svg viewBox="0 0 24 24" width="22" height="22" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="15 18 9 12 15 6"></polyline>
                    </svg>
                </button>
                <button type="button" class="resort-nav-btn resort-nav-next" aria-label="Next Slide">
                    <svg viewBox="0 0 24 24" width="22" height="22" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </button>
            </div>

            <!-- Pagination Bullets -->
            <div class="resort-swiper-pagination"></div>

        </div>

        <!-- SECTION ACTION FOOTER -->
        <div class="bb-action-footer reveal-bb">
            <a href="resort-details.php?destination=Saint+Martin" class="bb-cta-btn">
                <span>রিসোর্টের সব রুম ও বুকিং বিস্তারিত দেখুন</span>
                <i class="fa-solid fa-arrow-right"></i>
            </a>
            <div class="bb-quick-call">
                <i class="fa-solid fa-phone-volume"></i>
                <span>সরাসরি বুকিং ও পরামর্শে: <a href="tel:01608011776" style="color:inherit;text-decoration:none;"><strong>01608-011776</strong></a></span>
            </div>
        </div>

    </div>

</section>
<section class="trips-section" id="tripsSection">
    <div class="container trips-container">

        <!-- HEADER -->
        <div class="trips-head reveal-bb">
            <span class="trips-badge">
                <i class="fa-solid fa-compass"></i> এক্সক্লুসিভ ট্যুর প্যাকেজ • Explore Bangladesh
            </span>

            <h2>
                জনপ্রিয় <span>ট্যুর প্যাকেজসমূহ</span>
            </h2>

            <p>
                সাজেক ভ্যালি, সেন্টমার্টিন কিংবা সিলেটের পাহাড় ও চা বাগানের মায়ায় হারিয়ে যাওয়ার আকর্ষণীয় ট্যুর ইভেন্ট। বন্ধু ট্রাভেলের সাথে নিশ্চিন্তে বুক করুন আপনার স্বপ্নের ভ্রমণ।
            </p>

            <div class="trips-dest-chips">
                <span class="trips-dest-chip">🌊 সেন্টমার্টিন দ্বীপ</span>
                <span class="trips-dest-chip">☁️ মেঘের রাজ্য সাজেক</span>
                <span class="trips-dest-chip">🍃 শ্রীমঙ্গল ও সিলেট</span>
                <span class="trips-dest-chip">🛶 টাঙ্গুয়ার হাওড়</span>
                <span class="trips-dest-chip">🏞️ বান্দরবান পাহাড়</span>
            </div>
        </div>

        <!-- TRIP GRID -->
        <div class="trip-grid" id="tripGrid">

        <?php
        $query = mysqli_query($mysqli, "SELECT * FROM trips ORDER BY id DESC LIMIT 6");
        $i = 0;

        while($row = mysqli_fetch_assoc($query)){
            $i++;
            $trip_id = (int)$row['id'];

            // Query booked seats count
            $booked_q = mysqli_query($mysqli, "SELECT SUM(persons) as total FROM trip_bookings WHERE trip_id='$trip_id' AND status='Approved'");
            $booked_data = $booked_q ? mysqli_fetch_assoc($booked_q) : null;
            $booked_seats = (int)($booked_data['total'] ?? 0);
            $total_seats = !empty($row['total_seats']) ? (int)$row['total_seats'] : 40;
            $available = max(0, $total_seats - $booked_seats);

            // Fallback image
            $img_src = !empty($row['image']) && file_exists('assets/images/trip/' . $row['image']) 
                ? 'assets/images/trip/' . $row['image'] 
                : 'assets/images/trip/sajek.jpg';
        ?>

        <div class="trip-card <?php echo ($i > 3) ? 'hidden-card' : ''; ?>">

            <div class="trip-img">
                <img src="<?php echo $img_src; ?>" alt="<?php echo htmlspecialchars($row['title']); ?>" loading="lazy" decoding="async">
                <div class="trip-img-scrim"></div>

                <div class="trip-badge-top-left">
                    <i class="fa-solid fa-fire"></i> <?php echo ($i == 1) ? 'হট ডিল' : 'প্রিমিয়াম ট্যুর'; ?>
                </div>

                <div class="trip-date-badge">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span><?php echo (!empty($row['trip_date']) && $row['trip_date'] != '0000-00-00') ? date("d M, Y", strtotime($row['trip_date'])) : 'উইকেন্ড ট্রিপ'; ?></span>
                </div>

                <div class="trip-img-bottom">
                    <div class="trip-location-pill">
                        <i class="fa-solid fa-location-dot"></i>
                        <span><?php echo htmlspecialchars($row['location'] ?: 'বাংলাদেশ'); ?></span>
                    </div>

                    <?php if($available > 5): ?>
                        <div class="trip-seats-pill trip-seats-available">
                            <i class="fa-solid fa-circle"></i> <?php echo $available; ?> সিট বাকি
                        </div>
                    <?php elseif($available > 0): ?>
                        <div class="trip-seats-pill trip-seats-low">
                            <i class="fa-solid fa-triangle-exclamation"></i> মাত্র <?php echo $available; ?> সিট!
                        </div>
                    <?php else: ?>
                        <div class="trip-seats-pill trip-seats-full">
                            <i class="fa-solid fa-circle-xmark"></i> সিট পূর্ণ
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="trip-content">

                <h3><?php echo htmlspecialchars($row['title']); ?></h3>

                <div class="trip-specs">
                    <div class="trip-spec-item">
                        <i class="fa-solid fa-clock"></i>
                        <span><?php echo htmlspecialchars($row['duration'] ?: '২ দিন / ১ রাত'); ?></span>
                    </div>
                    <div class="trip-spec-item">
                        <i class="fa-solid fa-users"></i>
                        <span><?php echo htmlspecialchars($row['group_size'] ?: 'গ্রুপ ট্যুর'); ?></span>
                    </div>
                    <div class="trip-spec-item">
                        <i class="fa-solid fa-van-shuttle"></i>
                        <span><?php echo htmlspecialchars($row['transport'] ?: 'এসি/নন-এসি বাস'); ?></span>
                    </div>
                    <div class="trip-spec-item">
                        <i class="fa-solid fa-hotel"></i>
                        <span><?php echo !empty($row['accommodation']) ? htmlspecialchars($row['accommodation']) : 'রিসোর্ট ও হোটেল'; ?></span>
                    </div>
                </div>

                <div class="trip-footer">
                    <div class="trip-price-wrap">
                        <span class="trip-price-label">জনপ্রতি প্যাকেজ শুরু</span>
                        <?php if(!empty($row['price']) && $row['price'] > 0): ?>
                            <div class="trip-price-val">৳ <?php echo number_format($row['price']); ?> <small>/জন</small></div>
                        <?php else: ?>
                            <div class="trip-price-custom">আলোচনা সাপেক্ষে</div>
                        <?php endif; ?>
                    </div>
                    <a href="trip-details.php?id=<?php echo $row['id']; ?>" class="trip-btn">
                        <span>বিস্তারিত দেখুন</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>

            </div>

        </div>

        <?php } ?>

        </div>

        <!-- VIEW MORE -->
        <div class="view-more-wrap">
            <button id="viewMoreBtn">
                <i class="fa-solid fa-plus"></i> আরও ট্যুর প্যাকেজ দেখুন
            </button>
            <a href="trips.php" class="trips-browse-all">
                <span>সবগুলো ট্রিপ একসাথে এক্সপ্লোর করুন</span>
                <i class="fa-solid fa-arrow-up-right-from-square"></i>
            </a>
        </div>

    </div>
</section>
<section class="sponsor-section" id="partnersSection">
    <div class="container sponsor-container">

        <!-- LEFT: TRUSTED BY TEXT (Matching reference image) -->
        <div class="sponsor-title-col">
            <h2 class="sponsor-main-heading">
                Trusted by our<br>
                customers &<br>
                partners
            </h2>
            <p class="sponsor-sub-text">
                শীর্ষস্থানীয় রিসোর্ট, বিলাসবহুল হাউসবোট ও বিশ্বস্ত ট্রাভেল পার্টনারদের সমন্বয়ে সেরা ভ্রমণ সেবা।
            </p>
            <div class="sponsor-trust-pill">
                <i class="fa-solid fa-circle-check"></i>
                <span>১০০% ভেরিফাইড পার্টনারশিপ</span>
            </div>
        </div>

        <!-- VERTICAL DIVIDER -->
        <div class="sponsor-divider"></div>

        <!-- RIGHT: 3 MOVING ANIMATED TICKER ROWS -->
        <div class="sponsor-ticker-col">

            <!-- ROW 1 (Slides Left) -->
            <div class="ticker-row ticker-row-1">
                <div class="ticker-track track-left">
                    <!-- Partner 1 -->
                    <a href="boats.php" class="partner-badge" title="Musafir The Phoenix House Boat">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/musafir.webp" alt="Musafir" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Musafir The Phoenix</span>
                            <span class="partner-type">House Boat</span>
                        </div>
                    </a>

                    <!-- Partner 2 -->
                    <a href="resorts.php" class="partner-badge" title="Beach Bindu Eco Resort">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/Beach-bindu.webp" alt="Beach Bindu" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Beach Bindu Resort</span>
                            <span class="partner-type">Saintmartin</span>
                        </div>
                    </a>

                    <!-- Partner 3 -->
                    <a href="trips.php" class="partner-badge" title="Bondhu Travel Official">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/bondhu-travel.webp" alt="Bondhu Travel" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Bondhu Travel</span>
                            <span class="partner-type">Official Host</span>
                        </div>
                    </a>

                    <!-- Partner 4 -->
                    <a href="https://facebook.com/webbee" target="_blank" class="partner-badge" title="Web Bee Digital">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/webbee.webp" alt="Web Bee" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Web Bee</span>
                            <span class="partner-type">Tech Agency</span>
                        </div>
                    </a>

                    <!-- Partner 5 -->
                    <div class="partner-badge" title="bKash Payment Gateway">
                        <div class="partner-icon-box">
                            <img src="assets/images/bkash.webp" alt="bKash" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">bKash</span>
                            <span class="partner-type">Payment Partner</span>
                        </div>
                    </div>

                    <!-- Partner 6 -->
                    <div class="partner-badge" title="Nagad Digital Payment">
                        <div class="partner-icon-box">
                            <img src="assets/images/nagad.webp" alt="Nagad" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Nagad</span>
                            <span class="partner-type">Instant Pay</span>
                        </div>
                    </div>

                    <!-- DUPLICATE FOR SEAMLESS LOOP -->
                    <a href="boats.php" class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/musafir.webp" alt="Musafir" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Musafir The Phoenix</span>
                            <span class="partner-type">House Boat</span>
                        </div>
                    </a>

                    <a href="resorts.php" class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/Beach-bindu.webp" alt="Beach Bindu" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Beach Bindu Resort</span>
                            <span class="partner-type">Saintmartin</span>
                        </div>
                    </a>

                    <a href="trips.php" class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/bondhu-travel.webp" alt="Bondhu Travel" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Bondhu Travel</span>
                            <span class="partner-type">Official Host</span>
                        </div>
                    </a>

                    <a href="https://facebook.com/webbee" target="_blank" class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/webbee.webp" alt="Web Bee" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Web Bee</span>
                            <span class="partner-type">Tech Agency</span>
                        </div>
                    </a>

                    <div class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/bkash.webp" alt="bKash" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">bKash</span>
                            <span class="partner-type">Payment Partner</span>
                        </div>
                    </div>

                    <div class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/nagad.webp" alt="Nagad" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Nagad</span>
                            <span class="partner-type">Instant Pay</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ROW 2 (Slides Right) -->
            <div class="ticker-row ticker-row-2">
                <div class="ticker-track track-right">
                    <!-- Partner 1 -->
                    <div class="partner-badge" title="Visa Card Support">
                        <div class="partner-icon-box">
                            <img src="assets/images/visa.webp" alt="Visa" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Visa Secure</span>
                            <span class="partner-type">Global Cards</span>
                        </div>
                    </div>

                    <!-- Partner 2 -->
                    <div class="partner-badge" title="Mastercard Gateway">
                        <div class="partner-icon-box">
                            <img src="assets/images/mastercard.webp" alt="Mastercard" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Mastercard</span>
                            <span class="partner-type">Payment Gateway</span>
                        </div>
                    </div>

                    <!-- Partner 3 -->
                    <div class="partner-badge" title="Tourist Police Bangladesh">
                        <div class="partner-icon-box vector-icon" style="color:#2563eb;">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Tourist Police</span>
                            <span class="partner-type">Travel Safety</span>
                        </div>
                    </div>

                    <!-- Partner 4 -->
                    <div class="partner-badge" title="Tanguar Haor Cruise Network">
                        <div class="partner-icon-box vector-icon" style="color:#0284c7;">
                            <i class="fa-solid fa-ship"></i>
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Tanguar Cruise</span>
                            <span class="partner-type">Haor Tourism</span>
                        </div>
                    </div>

                    <!-- Partner 5 -->
                    <div class="partner-badge" title="Saint Martin Island Eco Travel">
                        <div class="partner-icon-box vector-icon" style="color:#0d9488;">
                            <i class="fa-solid fa-umbrella-beach"></i>
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Saint Martin Eco</span>
                            <span class="partner-type">Coral Island</span>
                        </div>
                    </div>

                    <!-- Partner 6 -->
                    <div class="partner-badge" title="Airlines Ticketing Network">
                        <div class="partner-icon-box vector-icon" style="color:#16a34a;">
                            <i class="fa-solid fa-plane-departure"></i>
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Airlines Network</span>
                            <span class="partner-type">Flight Booking</span>
                        </div>
                    </div>

                    <!-- DUPLICATE FOR SEAMLESS LOOP -->
                    <div class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/visa.webp" alt="Visa" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Visa Secure</span>
                            <span class="partner-type">Global Cards</span>
                        </div>
                    </div>

                    <div class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/mastercard.webp" alt="Mastercard" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Mastercard</span>
                            <span class="partner-type">Payment Gateway</span>
                        </div>
                    </div>

                    <div class="partner-badge">
                        <div class="partner-icon-box vector-icon" style="color:#2563eb;">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Tourist Police</span>
                            <span class="partner-type">Travel Safety</span>
                        </div>
                    </div>

                    <div class="partner-badge">
                        <div class="partner-icon-box vector-icon" style="color:#0284c7;">
                            <i class="fa-solid fa-ship"></i>
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Tanguar Cruise</span>
                            <span class="partner-type">Haor Tourism</span>
                        </div>
                    </div>

                    <div class="partner-badge">
                        <div class="partner-icon-box vector-icon" style="color:#0d9488;">
                            <i class="fa-solid fa-umbrella-beach"></i>
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Saint Martin Eco</span>
                            <span class="partner-type">Coral Island</span>
                        </div>
                    </div>

                    <div class="partner-badge">
                        <div class="partner-icon-box vector-icon" style="color:#16a34a;">
                            <i class="fa-solid fa-plane-departure"></i>
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Airlines Network</span>
                            <span class="partner-type">Flight Booking</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ROW 3 (Slides Left) -->
            <div class="ticker-row ticker-row-3">
                <div class="ticker-track track-left">
                    <!-- Partner 1 -->
                    <a href="resorts.php" class="partner-badge" title="Beach Bindu Eco Resort">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/Beach-bindu.webp" alt="Beach Bindu" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Beach Bindu Resort</span>
                            <span class="partner-type">Saintmartin</span>
                        </div>
                    </a>

                    <!-- Partner 2 -->
                    <a href="boats.php" class="partner-badge" title="Musafir The Phoenix House Boat">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/musafir.webp" alt="Musafir" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Musafir The Phoenix</span>
                            <span class="partner-type">House Boat</span>
                        </div>
                    </a>

                    <!-- Partner 3 -->
                    <a href="trips.php" class="partner-badge" title="Bondhu Travel">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/bondhu-travel.webp" alt="Bondhu Travel" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Bondhu Travel</span>
                            <span class="partner-type">Tour Operator</span>
                        </div>
                    </a>

                    <!-- Partner 4 -->
                    <div class="partner-badge" title="bKash Merchant Pay">
                        <div class="partner-icon-box">
                            <img src="assets/images/bkash.webp" alt="bKash" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">bKash</span>
                            <span class="partner-type">Instant Booking</span>
                        </div>
                    </div>

                    <!-- Partner 5 -->
                    <a href="https://facebook.com/webbee" target="_blank" class="partner-badge" title="Web Bee Studio">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/webbee.webp" alt="Web Bee" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Web Bee</span>
                            <span class="partner-type">Digital Partner</span>
                        </div>
                    </a>

                    <!-- Partner 6 -->
                    <div class="partner-badge" title="Mastercard Secure">
                        <div class="partner-icon-box">
                            <img src="assets/images/mastercard.webp" alt="Mastercard" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Mastercard</span>
                            <span class="partner-type">International Pay</span>
                        </div>
                    </div>

                    <!-- DUPLICATE FOR SEAMLESS LOOP -->
                    <a href="resorts.php" class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/Beach-bindu.webp" alt="Beach Bindu" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Beach Bindu Resort</span>
                            <span class="partner-type">Saintmartin</span>
                        </div>
                    </a>

                    <a href="boats.php" class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/musafir.webp" alt="Musafir" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Musafir The Phoenix</span>
                            <span class="partner-type">House Boat</span>
                        </div>
                    </a>

                    <a href="trips.php" class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/bondhu-travel.webp" alt="Bondhu Travel" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Bondhu Travel</span>
                            <span class="partner-type">Tour Operator</span>
                        </div>
                    </a>

                    <div class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/bkash.webp" alt="bKash" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">bKash</span>
                            <span class="partner-type">Instant Booking</span>
                        </div>
                    </div>

                    <a href="https://facebook.com/webbee" target="_blank" class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/sponsors/webbee.webp" alt="Web Bee" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Web Bee</span>
                            <span class="partner-type">Digital Partner</span>
                        </div>
                    </a>

                    <div class="partner-badge">
                        <div class="partner-icon-box">
                            <img src="assets/images/mastercard.webp" alt="Mastercard" loading="lazy" decoding="async">
                        </div>
                        <div class="partner-info">
                            <span class="partner-name">Mastercard</span>
                            <span class="partner-type">International Pay</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>
</section>

<section class="review-section">

    <div class="review-container">

        <!-- LEFT SIDE -->
        <div class="review-left">

            <h2>Share Your Travel Experience</h2>

            <p>
                Your journey matters. Share your experience and inspire others
                to explore amazing destinations with Bondhu Travel.
            </p>

           <ul>
    <li>✔️ Trusted by hundreds of travelers</li>
    <li>✔️ Real experiences, real stories</li>
    <li>✔️ Help others choose better trips</li>
</ul>

            <img src="assets/images/review.webp" alt="illustration" loading="lazy" decoding="async">

        </div>

        <!-- RIGHT SIDE FORM -->
        <div class="review-form">

            <form action="submit-review.php" method="POST" enctype="multipart/form-data">

                <div class="field">
                    <label>Category</label>
                    <select name="category" required>
                        <option value="">Select</option>
                        <option value="resort">Resort</option>
                        <option value="boat">Boat</option>
                        <option value="trip">Trip</option>
                    </select>
                </div>

                <div class="field">
                    <label>Name</label>
                    <input type="text" name="name" required>
                </div>

                <div class="field">
                    <label>Your Photo</label>
                    <input type="file" name="image" required>
                </div>

                <div class="field">
                    <label>Write Details</label>
                    <textarea name="review" rows="4" required></textarea>
                </div>

                <div class="field">
                    <label>Travel Images (1-5)</label>
                    <input type="file" name="travel_images[]" multiple required>
                </div>

                <div id="preview"></div>

                <button type="submit" class="submit-btn">Submit Review</button>

            </form>

        </div>

    </div>

</section>

<style>

</style>

<script>
window.addEventListener("load", function(){

    setTimeout(()=>{
        const ht = document.querySelector(".hero-title");
        const hs = document.querySelector(".hero-sub");
        const sc = document.querySelector(".hero-search-card");
        if (ht) ht.classList.add("show");
        if (hs) hs.classList.add("show");
        if (sc) sc.classList.add("show");
    }, 2000);

});
</script>

<!-- HERO SEARCH CARD LOGIC -->
<script>
document.addEventListener("DOMContentLoaded", function(){

    // TAB SWITCHING
    const tabs = document.querySelectorAll(".search-tab");
    const resortForm = document.getElementById("resortForm");
    const houseboatForm = document.getElementById("houseboatForm");
    const tripForm = document.getElementById("tripForm");
    let heroTripSwiper = null;

    function initTripSlider() {
        if (typeof Swiper !== "undefined") {
            if (!heroTripSwiper) {
                heroTripSwiper = new Swiper(".heroTripSwiper", {
                    slidesPerView: 1,
                    spaceBetween: 14,
                    grabCursor: true,
                    loop: false,
                    speed: 400,
                    observer: true,
                    observeParents: true,
                    observeSlideChildren: true,
                    navigation: {
                        nextEl: ".hero-trip-next",
                        prevEl: ".hero-trip-prev",
                    },
                    breakpoints: {
                        480: {
                            slidesPerView: 1.25,
                            spaceBetween: 14
                        },
                        680: {
                            slidesPerView: 2,
                            spaceBetween: 16
                        },
                        1020: {
                            slidesPerView: 3,
                            spaceBetween: 16
                        }
                    }
                });
            } else {
                heroTripSwiper.update();
            }
        }
    }

    tabs.forEach(tab => {
        tab.addEventListener("click", function(){
            tabs.forEach(t => t.classList.remove("active"));
            this.classList.add("active");

            // hide all forms
            resortForm.classList.add("hidden");
            houseboatForm.classList.add("hidden");
            tripForm.classList.add("hidden");

            const selected = this.dataset.tab;
            if(selected === "resort") {
                resortForm.classList.remove("hidden");
            } else if(selected === "houseboat") {
                houseboatForm.classList.remove("hidden");
            } else if(selected === "trip") {
                tripForm.classList.remove("hidden");
                setTimeout(initTripSlider, 50);
            }
        });
    });

    // CUSTOM DROPDOWNS
    const dropdowns = document.querySelectorAll(".custom-dropdown");
    dropdowns.forEach(dd => {
        const trigger = dd.querySelector(".dropdown-trigger");
        const valSpan = dd.querySelector(".dropdown-val");
        const hiddenInput = dd.querySelector('input[type="hidden"]');
        const items = dd.querySelectorAll(".dropdown-item");

        trigger.addEventListener("click", function(e){
            e.stopPropagation();
            // close other dropdowns
            dropdowns.forEach(other => {
                if (other !== dd) other.classList.remove("open");
            });
            dd.classList.toggle("open");
        });

        items.forEach(item => {
            item.addEventListener("click", function(e){
                e.stopPropagation();
                items.forEach(i => i.classList.remove("active"));
                item.classList.add("active");

                const val = item.getAttribute("data-value");
                const title = item.querySelector(".item-title").textContent;
                const icon = item.querySelector(".item-icon").innerHTML;

                valSpan.innerHTML = `<span class="opt-emoji">${icon}</span> ${title}`;
                hiddenInput.value = val;
                dd.classList.remove("open");
            });
        });
    });

    // Close dropdowns on outside click
    document.addEventListener("click", function(){
        dropdowns.forEach(dd => dd.classList.remove("open"));
    });

    // FLATPICKR DATE PICKERS
    const dateFormat = "d M, Y";

    if (typeof flatpickr !== "undefined") {
        // Resort check-in
        const startInput = resortForm.querySelector('[name="start_date"]');
        const endInput = resortForm.querySelector('[name="end_date"]');
        
        let checkOut = null;
        if (endInput) {
            checkOut = flatpickr(endInput, {
                dateFormat: "Y-m-d",
                altInput: true,
                altFormat: "d M, Y",
                minDate: new Date(new Date().getTime() + 86400000)
            });
        }

        if (startInput) {
            flatpickr(startInput, {
                dateFormat: "Y-m-d",
                altInput: true,
                altFormat: "d M, Y",
                minDate: "today",
                onChange: function(selectedDates){
                    if(selectedDates.length && checkOut){
                        checkOut.set("minDate", new Date(selectedDates[0].getTime() + 86400000));
                    }
                }
            });
        }

        // Houseboat travel date
        const hbDate = houseboatForm.querySelector('[name="travel_date"]');
        if (hbDate) {
            flatpickr(hbDate, {
                dateFormat: dateFormat,
                minDate: "today"
            });
        }
    }

});
</script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    var swiper = new Swiper(".mySwiper", {
    slidesPerView: 3,
    spaceBetween: 25,
    loop: true,

    autoplay: {
        delay: 3000,
        disableOnInteraction: false,
    },

    pagination: {
        el: ".swiper-pagination",
        clickable: true,
    },

    navigation: {
        nextEl: ".swiper-button-next",
        prevEl: ".swiper-button-prev",
    },

    breakpoints: {
        0: {
            slidesPerView: 1
        },
        768: {
            slidesPerView: 2
        },
        1024: {
            slidesPerView: 3
        }
    }
});
});
</script>
<script>
const reveals = document.querySelectorAll('.reveal-left, .reveal-right, .reveal-zoom');

const observer = new IntersectionObserver((entries)=>{
    entries.forEach(entry=>{
        if(entry.isIntersecting){
            entry.target.classList.add("active");
        }
    });
},{threshold:0.2});

reveals.forEach(el => observer.observe(el));
</script>
<script>
const counters = document.querySelectorAll('.counter');

const runCounter = (counter)=>{
    const target = +counter.getAttribute('data-target');
    let count = 0;

    const update = ()=>{
        const increment = target / 50;
        count += increment;

        if(count < target){
            counter.innerText = Math.floor(count);
            requestAnimationFrame(update);
        } else {
            counter.innerText = target + "+";
        }
    };

    update();
};

/* trigger on scroll */
const observer2 = new IntersectionObserver((entries)=>{
    entries.forEach(entry=>{
        if(entry.isIntersecting){
            runCounter(entry.target);
        }
    });
},{threshold:0.5});

counters.forEach(c=>{
    observer2.observe(c);
});
</script>
<script>
const boatCards = document.querySelectorAll('.reveal-up');

const boatObserver = new IntersectionObserver((entries)=>{
    entries.forEach(entry=>{
        if(entry.isIntersecting){
            entry.target.classList.add("active");
        }
    });
},{threshold:0.2});

boatCards.forEach(card => boatObserver.observe(card));
</script>
<script>
let visible = 3;
const viewMoreBtnEl = document.getElementById("viewMoreBtn");
const allTripCards = document.querySelectorAll(".trip-card");

if (viewMoreBtnEl && allTripCards.length <= 3) {
    viewMoreBtnEl.style.display = "none";
}

if (viewMoreBtnEl) {
    viewMoreBtnEl.addEventListener("click", function(){
        const cards = document.querySelectorAll(".trip-card");
        let shown = 0;

        for(let i = 0; i < cards.length; i++){
            if(cards[i].classList.contains("hidden-card") && shown < 3){
                cards[i].classList.remove("hidden-card");
                setTimeout(()=>{
                    cards[i].classList.add("show");
                }, 100);
                shown++;
            }
        }

        visible += 3;

        if(visible >= cards.length){
            this.style.display = "none";
        }
    });
}
</script>
<script>
const tripCards = document.querySelectorAll('.trip-card');

const observer = new IntersectionObserver((entries)=>{
    entries.forEach(entry=>{
        if(entry.isIntersecting){
            entry.target.classList.add("show");
        }
    });
},{threshold:0.2});

tripCards.forEach(card=>{
    observer.observe(card);
});
</script>
<script>
const input = document.querySelector('input[name="travel_images[]"]');
const preview = document.getElementById('preview');

input.addEventListener('change', ()=>{
    preview.innerHTML = "";

    [...input.files].slice(0,5).forEach(file=>{
        const reader = new FileReader();

        reader.onload = e=>{
            const img = document.createElement('img');
            img.src = e.target.result;
            preview.appendChild(img);
        };

        reader.readAsDataURL(file);
});
</script>
<script>
let visibleRooms = 6;

const rooms = document.querySelectorAll(".room-card-index");

/* INITIAL ANIMATION */
rooms.forEach((card, i)=>{
    if(i < 6){
        setTimeout(()=>{
            card.classList.add("show");
        }, i * 100);
    }
});

/* VIEW MORE */
document.getElementById("roomViewMore").addEventListener("click", function(){

    let shown = 0;

    rooms.forEach((card)=>{
        if(card.classList.contains("hidden-room") && shown < 6){

            card.classList.remove("hidden-room");

            setTimeout(()=>{
                card.classList.add("show");
            }, 100);

            shown++;
        }
    });

    visibleRooms += 6;

    if(visibleRooms >= rooms.length){
        this.style.display = "none";
    }
});
</script>

<script>

/* HOUSEBOAT GALLERY REVEAL */
const galleryReveal = document.querySelectorAll('.reveal-gallery');

const galleryObserver = new IntersectionObserver((entries)=>{

    entries.forEach(entry=>{

        if(entry.isIntersecting){
            entry.target.classList.add('active');
        }

    });

},{
    threshold:0.15
});

galleryReveal.forEach(el=>{
    galleryObserver.observe(el);
});

</script>
<script>

/* BEACH BINDHU ANIMATION */

const bbReveal =
document.querySelectorAll('.reveal-bb');

const bbObserver =
new IntersectionObserver((entries)=>{

    entries.forEach(entry=>{

        if(entry.isIntersecting){

            entry.target.classList.add('active');

        }

    });

},{
    threshold:.15
});

bbReveal.forEach(el=>{

    bbObserver.observe(el);

});
</script>

<script>
/* SAINT MARTIN PREMIUM RESORT - 3D COVERFLOW INITIALIZATION */
function initResortCoverflow() {
    if (typeof Swiper === 'undefined') {
        setTimeout(initResortCoverflow, 60);
        return;
    }

    const resortSwiper = new Swiper('.resortCoverflowSwiper', {
        effect: 'coverflow',
        grabCursor: true,
        centeredSlides: true,
        slidesPerView: 'auto',
        initialSlide: 3,
        loop: true,
        speed: 650,
        coverflowEffect: {
            rotate: 0,
            stretch: 45,
            depth: 130,
            modifier: 1.15,
            scale: 0.88,
            slideShadows: false,
        },
        autoplay: {
            delay: 3500,
            disableOnInteraction: false,
            pauseOnMouseEnter: true,
        },
        slideToClickedSlide: true,
        navigation: {
            nextEl: '.resort-nav-next',
            prevEl: '.resort-nav-prev',
        },
        pagination: {
            el: '.resort-swiper-pagination',
            clickable: true,
            dynamicBullets: true,
        },
        keyboard: {
            enabled: true,
            onlyInViewport: true,
        },
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initResortCoverflow);
} else {
    initResortCoverflow();
}
</script>
<?php include 'footer.php'; ?>


</body>
</html>