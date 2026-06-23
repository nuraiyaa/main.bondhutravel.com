<!DOCTYPE html>
<html lang="en">
    <meta charset="UTF-8">
    <?php
include 'config/config.php';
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
    <div class="logo">Bondhu Travel</div>

    <h1 class="hero-title">WELCOME TO BONDHU TRAVEL</h1>
<p class="hero-sub">Discover Boats, Resorts & Amazing Trips</p>
<br>
<p class="hero-sub">Chose Your Category</p>

<div class="buttons hero-buttons">
    <a href="boats.php" class="btn">🚤 Boats</a>
    <a href="resorts.php" class="btn">🏝️ Resort</a>
    <a href="trips.php" class="btn">🧳 Trips</a>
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

<section class="index-review">
    <div class="container">

        <div class="section-head">
            <h2>Traveler Reviews</h2>
        </div>

        <div class="review-slider">

            <?php
            $query = mysqli_query($mysqli, "SELECT * FROM review_images WHERE status=1 ORDER BY id DESC LIMIT 8");

            while($row = mysqli_fetch_assoc($query)){
            ?>

            <div class="review-card">
                <img src="assets/images/reviews/<?php echo $row['image']; ?>" alt="review" loading="lazy" decoding="async">
            </div>

            <?php } ?>

        </div>

        <div class="view-more-wrap">
            <a href="all-reviews.php" class="view-more-btn">View More Reviews →</a>
        </div>

    </div>
</section>

<!-- HOUSE BOAT GALLERY -->
<section class="houseboat-gallery-section">

    <div class="container">

        <div class="gallery-head reveal-gallery">
            <span class="gallery-tag">Luxury Experience</span>

            <h2>
                Explore Our <span>House Boats</span>
            </h2>

            <p>
                Discover premium interiors, luxury cabins, rooftop views
                and unforgettable moments on water.
            </p>
        </div>

        <!-- IMAGE GALLERY -->
        <div class="houseboat-gallery-grid">

            <div class="gallery-item large reveal-gallery">
                <img src="assets/images/houseboat-gallery/1.webp" alt="" loading="lazy" decoding="async">
            </div>

            <div class="gallery-item reveal-gallery">
                <img src="assets/images/houseboat-gallery/2.webp" alt="" loading="lazy" decoding="async">
            </div>

            <div class="gallery-item reveal-gallery">
                <img src="assets/images/houseboat-gallery/3.webp" alt="" loading="lazy" decoding="async">
            </div>

            <div class="gallery-item reveal-gallery">
                <img src="assets/images/houseboat-gallery/4.webp" alt="" loading="lazy" decoding="async">
            </div>

            <div class="gallery-item wide reveal-gallery">
                <img src="assets/images/houseboat-gallery/5.webp" alt="" loading="lazy" decoding="async">
            </div>
            <div class="gallery-item wide reveal-gallery">
                <img src="assets/images/houseboat-gallery/6.webp" alt="" loading="lazy" decoding="async">
            </div>
            <div class="gallery-item wide reveal-gallery">
                <img src="assets/images/houseboat-gallery/7.webp" alt="" loading="lazy" decoding="async">
            </div>
            <div class="gallery-item wide reveal-gallery">
                <img src="assets/images/houseboat-gallery/8.webp" alt="" loading="lazy" decoding="async">
            </div>
            <div class="gallery-item wide reveal-gallery">
                <img src="assets/images/houseboat-gallery/9.webp" alt="" loading="lazy" decoding="async">
            </div>
            <div class="gallery-item wide reveal-gallery">
                <img src="assets/images/houseboat-gallery/10.webp" alt="" loading="lazy" decoding="async">
            </div>


        </div>

        <!-- VIDEO SECTION -->
        <div class="gallery-video-wrap">

            <div class="video-card reveal-gallery">
                <video controls preload="none" poster="assets/images/houseboat-gallery/video-thumb1.webp">
                    <source src="assets/videos/boat1.webm" type="video/mp4">
                </video>

                <div class="video-content">
                    <h3>Rooftop Sunset View- Musafir The Phonenix House Boat</h3>
                    <p>Experience premium interiors & comfort</p>
                </div>
            </div>

            <div class="video-card reveal-gallery">
                <video controls poster="assets/images/houseboat-gallery/video-thumb2.webp">
                    <source src="assets/videos/boat2.webm" type="video/mp4">
                </video>

                <div class="video-content">
                    <h3>Luxury Cabin Tour- Musafir The Phonenix House Boat</h3>
                    <p>Enjoy the beautiful evening on water</p>
                </div>
            </div>

        </div>

    </div>

</section>
<!--
<section class="room-section-index">
    <div class="container">

        <div class="section-head center">
    <h2 class="premium-title">Choose Your Room</h2>
    <p class="premium-sub">Handpicked luxury rooms for your perfect stay</p>
</div>

        <?php
        $rooms = [
            ["name"=>"তিলোত্তমা
","img"=>"1.webp","price"=>11000],
            ["name"=>"চন্দ্রিমা","img"=>"2.webp","price"=>11000],

            ["name"=>"শেহজাদি
","img"=>"3.webp","price"=>9000],
            ["name"=>"গুলবাহার
","img"=>"4.webp","price"=>9000],
            ["name"=>"Stজাহানারা
","img"=>"5.webp","price"=>9000],
            ["name"=>"হুররাম
","img"=>"6.webp","price"=>9000],

            ["name"=>"সুলেমান
","img"=>"7.webp","price"=>8000],
            ["name"=>"বাহাদুর
","img"=>"8.webp","price"=>8000],
            ["name"=>"সম্রাট
","img"=>"9.webp","price"=>8000],
            ["name"=>"নবাব
","img"=>"10.webp","price"=>8000],

            ["name"=>"নূর জাহান
","img"=>"11.webp","price"=>7500],
            ["name"=>"সায়রা
","img"=>"12.webp","price"=>7500],
        ];
        ?>

        <div class="room-grid-index" id="roomGrid">

        <?php foreach($rooms as $i => $room): ?>
        <div class="room-card-index <?php echo ($i >= 6) ? 'hidden-room' : ''; ?>">

    <div class="room-img">
        <img src="assets/images/rooms/<?php echo $room['img']; ?>" loading="lazy" decoding="async">
        <div class="img-overlay"></div>
    </div>

    <div class="room-content">
        <h3><?php echo $room['name']; ?></h3>

        <div class="price">
            ৳ <?php echo number_format($room['price']); ?>
        </div>

        <a href="boats.php" class="reserve-btn">
            Reserve Now →
        </a>
    </div>

</div>
        <?php endforeach; ?>

        </div>

        <div class="view-more-wrap">
            <button id="roomViewMore">View More +</button>
        </div>

    </div>
</section>
-->
<!-- BEACH BINDHU ECO RESORT -->

<section class="beachbindu-section">

    <!-- BACKGROUND GLOW -->
    <div class="bb-glow bb-glow-1"></div>
    <div class="bb-glow bb-glow-2"></div>

    <div class="container">

        <!-- HEADER -->
        <div class="beachbindu-head reveal-bb">

            <span class="bb-tag">
                Saintmartin Premium Resort
            </span>

            <h2>
                Beach Bindhu
                <span>Eco Resort</span>
            </h2>

            <p>
                Experience luxury sea views, peaceful nature,
                premium cottages and unforgettable moments
                in Saintmartin Island.
            </p>

        </div>

        <!-- GALLERY -->
        <div class="beachbindu-grid">

            <div class="bb-card large reveal-bb">
                <img src="assets/images/beach-bindu/1.jpeg" loading="lazy" decoding="async">
            </div>

            <div class="bb-card reveal-bb">
                <img src="assets/images/beach-bindu/2.jpeg" loading="lazy" decoding="async">
            </div>

            <div class="bb-card reveal-bb">
                <img src="assets/images/beach-bindu/3.jpeg" loading="lazy" decoding="async">
            </div>

            <div class="bb-card reveal-bb">
                <img src="assets/images/beach-bindu/4.jpeg" loading="lazy" decoding="async">
            </div>

            <div class="bb-card wide reveal-bb">
                <img src="assets/images/beach-bindu/5.jpeg" loading="lazy" decoding="async">
            </div>

            <div class="bb-card reveal-bb">
                <img src="assets/images/beach-bindu/6.jpeg" loading="lazy" decoding="async">
            </div>

            <div class="bb-card reveal-bb">
                <img src="assets/images/beach-bindu/7.jpeg" loading="lazy" decoding="async">
            </div>

            <div class="bb-card wide reveal-bb">
                <img src="assets/images/beach-bindu/8.jpeg" loading="lazy" decoding="async">
            </div>

            <div class="bb-card reveal-bb">
                <img src="assets/images/beach-bindu/9.jpeg" loading="lazy" decoding="async">
            </div>

            <div class="bb-card reveal-bb">
                <img src="assets/images/beach-bindu/10.jpeg" loading="lazy" decoding="async">
            </div>

        </div>

    </div>

</section>
<section class="trips-section">
    <div class="container">

        <div class="section-head">
            <h2> Trip Packages</h2>
        </div>

        <div class="trip-grid" id="tripGrid">

        <?php
        $query = mysqli_query($mysqli, "SELECT * FROM trips LIMIT 6");
        $i = 0;

        while($row = mysqli_fetch_assoc($query)){
            $i++;
        ?>

        <div class="trip-card <?php echo ($i > 3) ? 'hidden-card' : ''; ?>">

            <div class="trip-img">
                <img src="assets/images/trip/<?php echo $row['image']; ?>" loading="lazy" decoding="async">
                <div class="trip-badge">Premium</div>
            </div>

            <div class="trip-content">

                <h3><?php echo $row['title']; ?></h3>

                <div class="trip-info">
    <span>📍 <?php echo $row['location']; ?></span>
    <span>⏱️ <?php echo $row['duration']; ?></span>
</div>

<div class="trip-meta">
    <span>👥 <?php echo $row['group_size']; ?></span>
    <span>🚐 <?php echo $row['transport']; ?></span>
</div>

<div class="trip-footer">
    <div class="price">৳ <?php echo number_format($row['price']); ?></div>
    <a href="trip-details.php?id=<?php echo $row['id']; ?>" class="trip-btn">
        View →
    </a>
</div>

            </div>

        </div>

        <?php } ?>

        </div>

        <!-- VIEW MORE -->
        <div class="view-more-wrap">
            <button id="viewMoreBtn">View More +</button>
        </div>

    </div>
</section>
<section class="sponsor-section">

    <div class="sponsor-head">
        <h2>Our <span>Partners</span></h2>
    </div>

    <div class="marquee">
        <div class="marquee-track">

            <!-- Musafir -->
            <a href="boats.php" class="sponsor-card premium">
                <img src="assets/images/sponsors/musafir.webp" alt="Musafir" loading="lazy" decoding="async">
                <h4>Musafir</h4>
                <p>The Phoenix House Boat</p>
                <span>House Boat</span>
            </a>

            <!-- Beach Bindu -->
            <a href="resorts.php" class="sponsor-card">
                <img src="assets/images/sponsors/Beach-bindu.webp" alt="Beach Bindu" loading="lazy" decoding="async">
                <h4>Beach Bindu</h4>
                <p>Eco Resort</p>
                <span>Saintmartin</span>
            </a>

            <!-- Bondhu Travel -->
            <a href="trips.php" class="sponsor-card highlight">
                <img src="assets/images/sponsors/bondhu-travel.webp"
                         alt="Bondhu Travel" loading="lazy" decoding="async">
                <h4>Bondhu Travel</h4>
                <p>Event Partner</p>
                <span>Official</span>
            </a>

            <!-- Web Bee -->
            <a href="#" class="sponsor-card">
                <img src="assets/images/sponsors/webbee.webp" alt="Web Bee" loading="lazy" decoding="async">
                <h4>Web Bee</h4>
                <p>Website Development</p>
                <span>Agency</span>
            </a>

            <!-- DUPLICATE (for loop) -->
            <a href="boats.php" class="sponsor-card premium">
                <img src="assets/images/sponsors/musafir.webp" loading="lazy" decoding="async">
                <h4>Musafir</h4>
                <p>The Phoenix House Boat</p>
                <span>House Boat</span>
            </a>

            <a href="resorts.php" class="sponsor-card">
                <img src="assets/images/sponsors/Beach-bindu.webp" loading="lazy" decoding="async">
                <h4>Beach Bindu</h4>
                <p>Eco Resort</p>
                <span>Saintmartin</span>
            </a>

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

        document.querySelector(".logo").classList.add("show");
        document.querySelector(".hero-title").classList.add("show");
        document.querySelector(".hero-sub").classList.add("show");
        document.querySelector(".hero-buttons").classList.add("show");

    }, 2000);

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

document.getElementById("viewMoreBtn").addEventListener("click", function(){

    const cards = document.querySelectorAll(".trip-card");

    let shown = 0;

    for(let i = 0; i < cards.length; i++){

        if(cards[i].classList.contains("hidden-card") && shown < 3){

            cards[i].classList.remove("hidden-card");

            setTimeout(()=>{
                cards[i].classList.add("show");
            },100);

            shown++;
        }
    }

    visible += 3;

    if(visible >= cards.length){
        this.style.display = "none";
    }

});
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
});
const slider = document.querySelector('.review-slider');

let scrollAmount = 0;

setInterval(()=>{
    if(slider){
        scrollAmount += 300;

        if(scrollAmount >= slider.scrollWidth){
            scrollAmount = 0;
        }

        slider.scrollTo({
            left: scrollAmount,
            behavior: 'smooth'
        });
    }
}, 2500);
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
<?php include 'footer.php'; ?>


</body>
</html>