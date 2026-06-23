<?php include('head.php'); ?>
<?php include('header.php'); ?>

<!-- HERO VIDEO SECTION -->
<section class="hero-video">

    <video autoplay muted loop playsinline class="bg-video">
        <source src="assets/bg-video/travel.mp4" type="video/mp4">
    </video>

    <div class="overlay"></div>

    <!-- SOCIAL ICONS -->
    <div class="social-icons">
        <a href="https://www.facebook.com/Bondhutravelbd/"><i class="fab fa-facebook-f"></i></a>
        <a href="https://www.facebook.com/groups/696736880829108/"><i class="fab fa-instagram"></i></a>
        <a href="#"><i class="fab fa-tiktok"></i></a>
        <a href="https://wa.me/+8801817761595"><i class="fab fa-whatsapp"></i></a>
    </div>

    <!-- HERO CONTENT -->
    <div class="hero-content">
        <span class="hero-tag">Explore The World</span>

        <h1 class="hero-title">
            Discover <br> Amazing Places
        </h1>

        <p class="hero-subtitle">
            Find great places to stay, eat, shop or visit from local experts.
        </p>

        <div class="hero-actions">
            <a href="#trips" class="hero-btn">Explore Trips</a>

            <a href="#" class="watch-btn">
               <i class="fa-solid fa-play">Watch Video</i>
            </a>
        </div>
        <div class="plane-wrapper">
    <svg viewBox="0 0 1440 200" class="plane-path">
        <path id="flightPath"
d="M0,150 
C200,50 400,250 600,120 
S900,200 1200,80 
S1400,150 1440,100"
fill="none" stroke="transparent"/>
    </svg>

    <div class="plane"><i class="fa-solid fa-plane"></i></div>
</div>
    </div>

    <!-- SCROLL DOWN -->
    <div class="scroll-down">
        <span></span>
        <p>Scroll Down</p>
    </div>

<div class="hero-shape">
    <svg viewBox="0 0 1440 200" preserveAspectRatio="none">
        <path class="wave1" d="M0,100 C400,200 900,0 1440,100 L1440,200 L0,200 Z"></path>
        <path class="wave2" d="M0,120 C500,250 1000,50 1440,120 L1440,200 L0,200 Z"></path>
    </svg>
</div>

</section>
<!-- TRIPS SECTION -->
<section id="trips" class="trips-section">
    <div class="container">

        <div class="trip-heading">
            <span>POPULAR TRIPS</span>
            <h2>Best <b>Trip</b> Comming In Next Somedays</h2>
            <p>We are very happy to welcome you for travelling with us. We have events every week end and holidays.</p>
        </div>

        <div class="trip-grid">

            <?php
            include('config/config.php');

            $query = "SELECT * FROM trips ORDER BY trip_date ASC";
            $result = mysqli_query($mysqli, $query);

            while($row = mysqli_fetch_assoc($result)) {

            $trip_id = $row['id']; // 🔥 MUST
        
            $booked = mysqli_fetch_assoc(mysqli_query($mysqli,
                "SELECT SUM(persons) as total 
                 FROM trip_bookings 
                 WHERE trip_id='$trip_id' AND status='Approved'"
            ));
        
            $booked_seats = $booked['total'] ?? 0;
        
            $available = $row['total_seats'] - $booked_seats;
            ?>

            <div class="trip-box">

                <div class="trip-img">
                    <img src="assets/images/trip/<?php echo $row['image']; ?>" loading="lazy" decoding="async">
                </div>

                <div class="trip-content">

                    <h3><?php echo $row['title']; ?></h3>

                    <div class="trip-meta">
                        <span>📅 <?php echo date("d M", strtotime($row['trip_date'])); ?></span>
<span>⏱ <?php echo $row['duration']; ?></span>
                        
                    </div>

                    <div class="trip-seat 
                    <?php 
                    if($available <= 0) echo 'full';
                    elseif($available <= 5) echo 'low';
                    else echo 'available';
                    ?>">
                        
                        <?php if($available > 0){ ?>
                        🟢 <?php echo $available; ?> Seats Available
                    <?php } else { ?>
                        🔴 Full
                    <?php } ?>
                    
                    </div>

                    <a href="trip-details.php?id=<?php echo $row['id']; ?>" class="view-btn">
                        View Details <i class="fa-solid fa-right-to-bracket"></i>
                    </a>

                </div>

            </div>

            <?php } ?>

        </div>
    </div>
</section>

<section class="packages-section">
    <div class="container">

        <div class="section-header">
            <span>PREMIUM PACKAGES</span>
            <h2>CUSTOMIZED PACKAGE</h2>
        </div>

        <div class="packages-slider swiper">
            <!-- NAVIGATION -->
            <div class="swiper-button-next"></div>
            <div class="swiper-button-prev"></div>
            
            <!-- PAGINATION -->
            <div class="swiper-pagination"></div>
            <div class="swiper-wrapper">

                <?php
                

                $query = "SELECT * FROM packages WHERE status='active' ORDER BY id DESC";
                $result = mysqli_query($mysqli, $query);

                while($row = mysqli_fetch_assoc($result)) {
                ?>

                <div class="swiper-slide">
                    <div class="package-card">

                        <img src="assets/images/packages/<?php echo $row['image']; ?>" loading="lazy" decoding="async">

                        <div class="package-overlay">

                            <div class="package-top">
                                <span class="price">৳<?php echo $row['price']; ?></span>
                            </div>

<div class="package-bottom">
    <h3><?php echo $row['title']; ?></h3>

    <p>
        <i class="fa-solid fa-location-dot"></i> <?php echo $row['location']; ?> 
        &nbsp;•&nbsp; 
        <i class="fa-regular fa-clock"></i> <?php echo $row['duration']; ?>
    </p>

    <a href="package-details.php?id=<?php echo $row['id']; ?>" class="book-btn">
        View Package <i class="fa-solid fa-arrow-right"></i>
    </a>
</div>

                        </div>

                    </div>
                </div>

                <?php } ?>

            </div>

        </div>

    </div>
</section>

<section class="blog-section">
    <div class="container">

        <div class="section-header">
            <span>OUR BLOG</span>
            <h2>Latest Travel Stories</h2>
        </div>

        <div class="blog-grid">

            <?php
            $query = "SELECT * FROM blogs WHERE status='active' ORDER BY created_at DESC LIMIT 10";
            $result = mysqli_query($mysqli, $query);

            while($row = mysqli_fetch_assoc($result)) {
            ?>

            <div class="blog-card">

                <div class="blog-img">
                    <img src="assets/images/blog/<?php echo $row['image']; ?>" loading="lazy" decoding="async">
                </div>

                <div class="blog-content">

                    <h3><?php echo $row['title']; ?></h3>

                    <div class="blog-meta">
    <span>
        <i class="fa-regular fa-calendar"></i>
        <?php echo date("d M Y", strtotime($row['created_at'])); ?>
    </span>

    <span>
        <i class="fa-regular fa-user"></i>
        <?php echo $row['author']; ?>
    </span>
</div>

<a href="blog-details.php?id=<?php echo $row['id']; ?>" class="blog-btn">
    View Details <i class="fa-solid fa-arrow-right"></i>
</a>

                </div>

            </div>

            <?php } ?>

        </div>

        <div class="blog-more">
            <a href="blogs.php" class="view-more-btn">VIEW MORE <i class="fa-solid fa-angles-right"></i></a>
        </div>

    </div>
</section>

<section class="review-section">
    <div class="container">

        <div class="section-header">
            <span>TESTIMONIALS</span>
            <h2>What Our Travelers Say</h2>
        </div>
        
        <div class="review-grid">

            <?php
            $query = "SELECT * FROM reviews WHERE status='active' ORDER BY id DESC LIMIT 5";
            $result = mysqli_query($mysqli, $query);

            while($row = mysqli_fetch_assoc($result)) {

                $short = substr($row['review'], 0, 120);
            ?>
            <div class="review-arc">
            <div class="review-card">

                <div class="review-profile-row">
                    <div class="review-img">
                        <img src="assets/images/reviews/<?php echo htmlspecialchars($row['image']); ?>" onerror="this.onerror=null;this.src='assets/images/default.jpg';" loading="lazy" decoding="async">
                    </div>
                    <div class="review-info">
                        <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                        <span class="role"><?php echo htmlspecialchars($row['role']); ?></span>
                    </div>
                </div>

                <p class="review-text">
                    <span class="quote">”</span>
                    <?php echo htmlspecialchars($short); ?>...
                </p>

                <button class="read-more-btn" 
                    data-full="<?php echo htmlspecialchars($row['review'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                    data-name="<?php echo htmlspecialchars($row['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                    data-image="assets/images/reviews/<?php echo htmlspecialchars($row['image']); ?>">
                    Read More →
                </button>

            </div>
            </div>
            <?php } ?>

        </div>

        <div class="review-more">
            <a href="reviews.php" class="view-more-btn">VIEW MORE <i class="fa-solid fa-angles-right"></i></a>
        </div>

    </div>
</section>

<style>
    /* HERO VIDEO */
.hero-video {
    position: relative;
    height: 100vh;
    overflow: hidden;
}

.bg-video {
    position: absolute;
    width: 100%;
    height: 100%;
    object-fit: cover;
    top: 0;
    left: 0;
    z-index: 1;
}

.overlay {
    position: absolute;
    width: 100%;
    height: 100%;
    background: linear-gradient(to bottom, rgba(0,0,0,0.3), rgba(0,0,0,0.7));
    z-index: 2;
}

.hero-content {
    position: relative;
    z-index: 3;
    color: #fff;
    text-align: center;
    top: 50%;
    transform: translateY(-50%);
    animation: fadeUp 1.5s ease;
}

.hero-title {
    font-size: 60px;
    font-weight: 700;
}

.hero-subtitle {
    margin: 15px 0;
    font-size: 20px;
}

.hero-btn {
    padding: 12px 30px;
    background: #ff7a00;
    color: #fff;
    border-radius: 30px;
    text-decoration: none;
    transition: 0.4s;
}

.hero-btn:hover {
    background: #ff5500;
    transform: scale(1.05);
}
/* HERO TAG */
.hero-tag {
    color: #ff7a00;
    font-size: 18px;
    letter-spacing: 2px;
    margin-bottom: 10px;
    display: inline-block;
}

/* HERO TITLE IMPROVE */
.hero-title {
    font-size: 70px;
    font-weight: 800;
    line-height: 1.1;
}

/* ACTION BUTTONS */
.hero-actions {
    margin-top: 25px;
}

.watch-btn {
    margin-left: 20px;
    color: #fff;
    text-decoration: none;
    font-size: 16px;
}

/* SOCIAL ICONS */
.social-icons {
    position: absolute;
    right: 30px;
    top: 50%;
    transform: translateY(-50%);
    z-index: 4;
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.social-icons a {
    width: 45px;
    height: 45px;
    border: 1px solid rgba(255,255,255,0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    color: #fff;
    transition: 0.3s;
}

.social-icons a:hover {
    background: #ff7a00;
    border-color: #ff7a00;
}

/* SCROLL DOWN */
.scroll-down {
    position: absolute;
    bottom: 70px;
    left: 50%;
    transform: translateX(-50%);
    text-align: center;
    color: #fff;
    z-index: 4;
}

.scroll-down span {
    display: block;
    width: 25px;
    height: 40px;
    border: 2px solid #fff;
    border-radius: 20px;
    margin: auto;
    position: relative;
}

.scroll-down span::after {
    content: '';
    width: 5px;
    height: 8px;
    background: #fff;
    position: absolute;
    top: 8px;
    left: 50%;
    transform: translateX(-50%);
    animation: scrollAnim 1.5s infinite;
}

@keyframes scrollAnim {
    0% { opacity: 0; top: 8px; }
    50% { opacity: 1; top: 18px; }
    100% { opacity: 0; top: 25px; }
}

/* CURVE SHAPE */
.hero-shape {
    position: absolute;
    bottom: -1px;
    width: 100%;
    z-index: 3;
}

.hero-shape svg {
    width: 100%;
    height: 120px;
}

.hero-shape path {
    fill: #f8f9fb;
}

/* RESPONSIVE FIX */
@media (max-width: 768px) {

    .hero-title {
        font-size: 36px;
    }

    .social-icons {
        right: 10px;
    }

    .hero-actions {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .watch-btn {
        margin-left: 0;
    }
}
/* TRIPS SECTION */
/* New */
.trip-heading {
    text-align: center;
    margin-bottom: 50px;
}

.trip-heading span {
    color: #ff7a00;
    font-size: 14px;
    letter-spacing: 2px;

}
.trip-heading h2 {
    font-family: 'Playfair Display', serif;
    font-size: 42px;
    font-weight: 700;
}

.trip-heading p {
    max-width: 600px;
    margin: 10px auto 0;
    color: #666;
}

/* GRID */
.trip-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 30px;
}
/* CARD */
.trip-box {
    background: #fff;
    border-radius: 18px;
    overflow: hidden;
    transition: 0.4s ease;
    box-shadow: 0 10px 40px rgba(0,0,0,0.08);
    position: relative;
}
.trip-box:hover {
    transform: translateY(-12px);
    box-shadow: 0 20px 60px rgba(0,0,0,0.15);
}

/* HOVER GLOW EFFECT */
.trip-box::before {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: 18px;
    background: linear-gradient(120deg, transparent, rgba(255,122,0,0.2), transparent);
    opacity: 0;
    transition: 0.4s;
    pointer-events: none;
}

.trip-box:hover::before {
    opacity: 1;
}
/* IMAGE */
.trip-img img {
    width: 100%;
    height: 200px;
    object-fit: cover;
    overflow: hidden;
    transition: 0.6s;
}
.trip-box:hover img {
    transform: scale(1.1);
}
/* CONTENT */
.trip-content {
    padding: 20px;
    text-align: center;
}
.trip-content h3 {
    font-size: 18px;
    font-weight: 600;
    color: #007c91;
    margin-bottom: 12px;
}


/* META */
.trip-meta {
    display: flex;
    justify-content: center;
    gap: 15px;
    font-size: 13px;
    color: #888;
    margin-bottom: 10px;
}

/* SEAT BADGE */
.trip-seat {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    margin-bottom: 15px;
}


/* COLORS */
.trip-seat.available {
    background: rgba(0, 200, 83, 0.1);
    color: #00a844;
}

.trip-seat.low {
    background: rgba(255, 152, 0, 0.1);
    color: #ff9800;
}
.trip-seat.full {
    background: rgba(255, 0, 0, 0.1);
    color: red;
}
@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
}

/* BUTTON CENTER + PREMIUM */
.view-btn {
    display: inline-block;
    background: linear-gradient(135deg, #00a8b5, #00838f);
    color: #fff;
    padding: 10px 20px;
    border-radius: 30px;
    text-decoration: none;
    font-size: 14px;
    transition: 0.3s;
}

.view-btn:hover {
    transform: scale(1.05);
}



/* RESPONSIVE */
@media(max-width: 1200px){
    .trip-grid {
        grid-template-columns: repeat(3,1fr);
    }
}

@media(max-width: 768px){
    .trip-grid {
        grid-template-columns: repeat(2,1fr);
    }

    .trip-heading h2 {
        font-size: 30px;
    }
}

@media(max-width: 480px){
    .trip-grid {
        grid-template-columns: 1fr;
    }
}



.trips-section {
    padding: 100px 0;
    background: linear-gradient(180deg, #f8f9fb, #ffffff);
}

.section-title {
    text-align: center;
    font-size: 32px;
    margin-bottom: 40px;
}




.trip-card img {
    width: 100%;
    height: 280px;
    object-fit: cover;
    transition: 0.6s;
}


.trip-card:hover img {
    transform: scale(1.1);
}

.trip-card:hover .trip-overlay {
    transform: translateY(0);
}

/* ANIMATION */
@keyframes fadeUp {
    from {
        opacity: 0;
        transform: translateY(80px);
    }
    to {
        opacity: 1;
        transform: translateY(-50%);
    }
}

/* RESPONSIVE */


@media (max-width: 576px) {
    .trip-grid {
        grid-template-columns: 1fr;
    }

    .hero-title {
        font-size: 28px;
    }

    .hero-subtitle {
        font-size: 16px;
    }
}
/* PLANE */
.plane-wrapper {
    position: absolute;
    bottom: 80px;
    width: 100%;
    z-index: 4;
    pointer-events: none;
}

.plane {
    position: absolute;
    font-size: 22px;
    color: #ff7a00;
    z-index: 999;
}
.plane::after {
    content: "";
    position: absolute;
    width: 40px;
    height: 2px;
    background: linear-gradient(to right, #ff7a00, transparent);
    top: 50%;
    left: -40px;
}
/* WAVE ANIMATION */
.wave1 {
    fill: #f8f9fb;
    animation: waveMove 6s linear infinite;
}

.wave2 {
    fill: #ffffff;
    opacity: 0.6;
    animation: waveMove 10s linear infinite reverse;
}

@keyframes waveMove {
    0% { transform: translateX(0); }
    100% { transform: translateX(-100px); }
}

/* PARALLAX EFFECT */
.bg-video {
    transform: scale(1.1);
    transition: transform 6s ease;
}

.hero-video:hover .bg-video {
    transform: scale(1.2);
}

/* BUTTON MICRO INTERACTION */
.hero-btn {
    box-shadow: 0 10px 30px rgba(255,122,0,0.4);
}

.hero-btn:hover {
    transform: translateY(-3px) scale(1.05);
}

/* ===============================
   MOBILE PREMIUM TRIPS
================================ */
@media (max-width: 768px) {

    .trips-section {
        padding: 60px 15px;
    }

    .trip-grid {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .trip-box {
        border-radius: 20px;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 15px 40px rgba(0,0,0,0.08);
        transition: 0.4s;
    }

    /* IMAGE FULL WIDTH */
    .trip-img img {
        height: 180px;
        border-radius: 20px 20px 0 0;
    }

    /* CONTENT */
    .trip-content {
        padding: 16px;
        text-align: center;
    }

    .trip-content h3 {
        font-size: 16px;
        margin-bottom: 8px;
    }

    /* META CENTER */
    .trip-meta {
        justify-content: center;
        gap: 8px;
        font-size: 12px;
    }

    /* SEAT BADGE */
    .trip-seat {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        margin: 8px 0;
    }

    /* BUTTON */
    .view-btn {
        display: inline-block;
        padding: 8px 16px;
        border-radius: 25px;
        font-size: 13px;
    }

}

@media (max-width: 768px) {

    .trip-box:hover {
        transform: scale(1.02);
    }

    .trip-img img {
        transition: 0.5s;
    }

    .trip-box:active {
        transform: scale(0.98);
    }

}
/* Package-section */
.packages-section {
    padding: 100px 0;
    background: #fff;
}

.section-header {
    text-align: center;
    margin-bottom: 50px;
}

.section-header span {
    color: #ff7a00;
    letter-spacing: 2px;
    font-size: 14px;
}

.section-header h2 {
    font-family: 'Playfair Display', serif;
    font-size: 40px;
}

/* CARD */
.package-card {
    position: relative;
    border-radius: 20px;
    overflow: hidden;
    height: 350px;
}

.package-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: 0.6s;
}

/* OVERLAY */
.package-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.7), transparent);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 20px;
    color: #fff;
}

/* PRICE BADGE */
.price {
    background: #ff7a00;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 14px;
}

/* CONTENT */
.package-bottom h3 {
    font-size: 20px;
}

.package-bottom p {
    font-size: 13px;
    opacity: 0.8;
}

/* BUTTON */
.book-btn {
    display: inline-block;
    margin-top: 10px;
    background: #00a8b5;
    padding: 8px 16px;
    border-radius: 20px;
    color: #fff;
    text-decoration: none;
}

/* HOVER */
.package-card:hover img {
    transform: scale(1.1);
}

/* SWIPER FIX */
.swiper {
    padding-bottom: 40px;
}
/* ARROWS */
.swiper-button-next,
.swiper-button-prev {
    width: 45px;
    height: 45px;
    background: rgba(0,0,0,0.5);
    border-radius: 50%;
    color: #fff;
    backdrop-filter: blur(10px);
    transition: 0.3s;
}

.swiper-button-next::after,
.swiper-button-prev::after {
    font-size: 16px;
    font-weight: bold;
}

/* POSITION */
.swiper-button-next {
    right: 10px;
}
.swiper-button-prev {
    left: 10px;
}

/* HOVER */
.swiper-button-next:hover,
.swiper-button-prev:hover {
    background: #ff7a00;
    transform: translateY(-50%) scale(1.1);
}

/* PAGINATION DOTS */
.swiper-pagination-bullet {
    background: #ccc;
    opacity: 1;
}

.swiper-pagination-bullet-active {
    background: #ff7a00;
}

/*Blog Section */
/* BLOG SECTION */
.blog-section {
    padding: 100px 0;
    background: #f8f9fb;
}

/* GRID */
.blog-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
}

/* CARD */
.blog-card {
    background: #fff;
    border-radius: 15px;
    overflow: hidden;
    transition: 0.4s;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
}

.blog-card:hover {
    transform: translateY(-10px);
}

/* IMAGE */
.blog-img img {
    width: 100%;
    height: 220px;
    object-fit: cover;
}

/* CONTENT */
.blog-content {
    padding: 15px;
    text-align: center;
}

.blog-content h3 {
    font-size: 17px;
    margin-bottom: 10px;
}

/* META */
.blog-meta {
    display: flex;
    justify-content: center;
    gap: 15px;
    font-size: 13px;
    color: #777;
    margin-bottom: 10px;
}

/* BUTTON */
.blog-btn {
    display: inline-block;
    background: #00a8b5;
    color: #fff;
    padding: 8px 15px;
    border-radius: 20px;
    text-decoration: none;
    font-size: 13px;
}

.blog-btn:hover {
    background: #00838f;
}

/* VIEW MORE */
.blog-more {
    text-align: center;
    margin-top: 30px;
}

.view-more-btn {
    background: #00a8b5;
    color: #fff;
    padding: 10px 25px;
    border-radius: 30px;
    text-decoration: none;
}

/* RESPONSIVE */
@media(max-width: 992px){
    .blog-grid {
        grid-template-columns: repeat(2,1fr);
    }
}

@media(max-width: 576px){
    .blog-grid {
        grid-template-columns: 1fr;
    }
}

/* Review */
/* SECTION */
.review-section {
    padding: 100px 0;
    background: linear-gradient(180deg, #ffffff, #f8fafc);
    text-align: center;
    overflow: hidden;
}

/* GRID */
.review-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
    margin-top: 40px;
}

@media(max-width: 991px) {
    .review-grid {
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    }
}

/* CARD */
.review-card {
    background: #ffffff;
    border-radius: 20px;
    padding: 30px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.04);
    transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
    position: relative;
    text-align: left;
    display: flex;
    flex-direction: column;
    height: 100%;
}

.review-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 45px rgba(15, 23, 42, 0.08);
    border-color: #ff7a00;
}

/* PROFILE ROW */
.review-profile-row {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.review-img {
    flex-shrink: 0;
}

.review-img img {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #ff7a00;
    box-shadow: 0 4px 10px rgba(255, 122, 0, 0.15);
}

.review-info h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
    color: #0f172a;
}

.role {
    font-size: 12.5px;
    color: #64748b;
    font-weight: 600;
}

/* TEXT */
.review-text {
    font-size: 14.5px;
    line-height: 1.6;
    color: #475569;
    margin-bottom: 20px;
    flex-grow: 1;
    position: relative;
}

/* BIG QUOTE */
.quote {
    font-size: 50px;
    color: rgba(255, 122, 0, 0.1);
    position: absolute;
    right: 0;
    bottom: -20px;
    font-family: Georgia, serif;
    pointer-events: none;
}

/* BUTTON */
.read-more-btn {
    background: rgba(0, 168, 181, 0.06);
    color: #00838f;
    border: 1px solid rgba(0, 168, 181, 0.15);
    padding: 8px 16px;
    border-radius: 30px;
    cursor: pointer;
    font-weight: 700;
    font-size: 12px;
    transition: all 0.2s ease;
    align-self: flex-start;
}

.read-more-btn:hover {
    background: #00a8b5;
    color: #ffffff;
    border-color: #00a8b5;
}

/* VIEW MORE */
.review-more {
    margin-top: 50px;
}
/*Modal */
/* BACKDROP */
.review-modal {
    position: fixed;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(0,0,0,0.6);
    backdrop-filter: blur(8px);
    opacity: 0;
    visibility: hidden;
    transition: 0.4s;
    z-index: 9999;
}

/* ACTIVE STATE */
.review-modal.active {
    opacity: 1;
    visibility: visible;
}

/* BOX */
.modal-box {
    width: 90%;
    max-width: 500px;
    padding: 30px;
    border-radius: 20px;
    box-shadow: 0 20px 80px rgba(0,0,0,0.5);
    background: rgba(255,255,255,0.08);
    backdrop-filter: blur(20px);

    border: 1px solid rgba(255,255,255,0.2);

    transform: translateY(40px) scale(0.95);
    transition: 0.4s;
}

/* ANIMATION */
.review-modal.active .modal-box {
    transform: translateY(0) scale(1);
}

/* CLOSE BUTTON */
.modal-close {
    position: absolute;
    top: 15px;
    right: 20px;
    font-size: 24px;
    background: none;
    border: none;
    color: #fff;
    cursor: pointer;
}

/* HEADER */
.modal-header {
    text-align: center;
    margin-bottom: 20px;
    color: #fff;
}

.modal-header h3 {
    font-family: 'Playfair Display', serif;
    font-size: 24px;
}

/* BIG QUOTE */
.quote-big {
    font-size: 60px;
    color: #ff7a00;
}

/* TEXT */
.modal-body p {
    font-size: 15px;
    color: #eee;
    line-height: 1.6;
    text-align: center;
}
/* USER BLOCK */
.modal-user {
    text-align: center;
    margin-bottom: 15px;
}

/* ROUND IMAGE */
.modal-user img {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid rgba(255,255,255,0.5);
    box-shadow: 0 10px 30px rgba(0,0,0,0.4);
}

/* NAME */
.modal-user h4 {
    margin-top: 8px;
    font-size: 14px;
    color: #fff;
    font-weight: 500;
}
/* MOBILE REVIEW FIX */

@media (max-width: 768px){

    .review-section{
        overflow: hidden;
        position: relative;
    }

    .review-grid{
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap;

        gap: 15px;

        width: fit-content; /* ðŸ”¥ max-content â†’ change */
        will-change: transform;
    }

    .review-arc{
        min-width: 80vw; /* ðŸ”¥ responsive width */
        flex: 0 0 auto;

        transform: scale(0.95);
        opacity: 0.8;
    }

}
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/MotionPathPlugin.min.js" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js" defer></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
gsap.registerPlugin(ScrollTrigger);

// HERO TEXT ANIMATION
gsap.from(".hero-tag", {
    y: 30,
    opacity: 0,
    duration: 1,
    delay: 0.3
});

gsap.from(".hero-title", {
    y: 80,
    opacity: 0,
    duration: 1.2,
    delay: 0.5
});

gsap.from(".hero-subtitle", {
    y: 50,
    opacity: 0,
    duration: 1,
    delay: 0.8
});

gsap.from(".hero-btn", {
    scale: 0.8,
    opacity: 0,
    duration: 0.8,
    delay: 1
});

// SOCIAL ICONS FLOAT
gsap.to(".social-icons a", {
    y: -10,
    repeat: -1,
    yoyo: true,
    duration: 1.5,
    stagger: 0.2
});

// AIRPLANE MOTION
gsap.registerPlugin(MotionPathPlugin);

// snake smooth motion
gsap.to(".plane", {
    motionPath: {
        path: "#flightPath",
        align: "#flightPath",
        autoRotate: true,
        alignOrigin: [0.5, 0.5]
    },
    duration: 8,
    repeat: -1,
    ease: "power1.inOut"
});
// SCROLL FADE EFFECT
gsap.from(".trip-card", {
    scrollTrigger: ".trip-grid",
    y: 80,
    opacity: 0,
    duration: 1,
    stagger: 0.3
});
gsap.utils.toArray(".trip-box").forEach((box) => {
    gsap.from(box, {
        scrollTrigger: {
            trigger: box,
            start: "top 85%",
        },
        y: 50,
        opacity: 0,
        duration: 0.8
    });
});
new Swiper(".packages-slider", {
    slidesPerView: 3,
    spaceBetween: 30,
    loop: true,
    autoplay: {
        delay: 3000,
    },

    navigation: {
        nextEl: ".swiper-button-next",
        prevEl: ".swiper-button-prev",
    },

    pagination: {
        el: ".swiper-pagination",
        clickable: true,
    },

    breakpoints: {
        0: { slidesPerView: 1 },
        768: { slidesPerView: 2 },
        1024: { slidesPerView: 3 }
    }
});
gsap.utils.toArray(".review-card").forEach((card, i) => {
    gsap.from(card, {
        scrollTrigger: {
            trigger: card,
            start: "top 85%",
        },
        x: 120,          // right à¦¥à§‡à¦•à§‡ à¦†à¦¸à¦¬à§‡
        opacity: 0,
        duration: 1,
        delay: i * 0.1,
        ease: "power3.out"
    });
});
});
</script>
<div id="reviewModal" class="review-modal">
    <div class="modal-box">

        <button class="modal-close">&times;</button>

        <div class="modal-header">

            <!-- AVATAR -->
            <div class="modal-user">
                <img id="modalImage" src="">
                <h4 id="modalName"></h4>
            </div>

            <span class="quote-big">“</span>
            <h3>Traveler Review</h3>

        </div>

        <div class="modal-body">
            <p id="fullReview"></p>
        </div>

    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function(){

    const buttons = document.querySelectorAll(".read-more-btn");
    const modal = document.getElementById("reviewModal");

    const text = document.getElementById("fullReview");
    const name = document.getElementById("modalName");
    const image = document.getElementById("modalImage");

    const closeBtn = document.querySelector(".modal-close");

    buttons.forEach(btn => {
        btn.addEventListener("click", () => {

            text.innerText = btn.getAttribute("data-full");
            name.innerText = btn.getAttribute("data-name");
            image.src = btn.getAttribute("data-image");

            modal.classList.add("active");
        });
    });

    closeBtn.addEventListener("click", () => {
        modal.classList.remove("active");
    });

    modal.addEventListener("click", (e) => {
        if(e.target === modal){
            modal.classList.remove("active");
        }
    });

});
<script>
document.addEventListener("DOMContentLoaded", function() {
const track = document.querySelector(".review-grid");

const cards = [...track.children];
cards.forEach(card => {
    const clone = card.cloneNode(true);
    track.appendChild(clone);
});

let position = 0;

function animate(){
    position -= 0.4;

    if(Math.abs(position) >= track.scrollWidth / 2){
        position = 0;
    }

    track.style.transform = `translateX(${position}px)`;
    requestAnimationFrame(animate);
}

animate();
});
</script>
<?php include('footer.php'); ?>