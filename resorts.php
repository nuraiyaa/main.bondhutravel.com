<?php
include 'config/config.php';

date_default_timezone_set("Asia/Dhaka");
$today = date("Y-m-d");
$tomorrow = date("Y-m-d", strtotime("+1 day"));

// Fetch Data
$resorts = $mysqli->query("SELECT * FROM resorts ORDER BY id DESC");
$promos = $mysqli->query("SELECT * FROM promotions");
$destinations = $mysqli->query("SELECT * FROM destinations");
?>

<!DOCTYPE html>
<html lang="en">
<?php

$page_title = "Best Resort in Saint Martin | Bondhu Travel";

$page_description = "Discover the best beach resorts in Saint Martin with affordable booking and premium stay experience.";

$page_keywords = "best resort in saint martin, saint martin resort booking";

include 'head.php';

?>

<body>

<?php include 'header.php'; ?>

<!-- VIDEO BACKGROUND -->
<video autoplay muted loop id="bgVideo">
    <source src="assets/bg-video/resort-bg.mp4" type="video/mp4">
</video>

<div class="overlay-dark"></div>

<div class="main-container">

    <!-- LEFT CONTENT -->
    <div class="left-content">

        <!-- PROMO -->
<div class="promo-banner">

    <div class="promo-left">
        <span class="promo-sub">এই গরমে</span>
        <h2 class="promo-title">সেন্টমার্টিনে</h2>
    </div>

    <div class="promo-right">
        <p class="promo-desc">রিসোর্ট বুকিং এ পাচ্ছেন সর্বোচ্চ</p>
        <h3 class="promo-offer">৫০% ডিসকাউন্ট</h3>
    </div>

    <!-- animated shine -->
    <div class="promo-shine"></div>

</div>
<br>
<br>

<div class="mobile-form">
    <div class="modern-form">

        <h3>Find Your Perfect Resort in Saintmartin</h3>

        <form action="resort-details.php">

            <!-- DESTINATION -->
          <div class="custom-select">
    <div class="select-box">
        <span class="selected">Select Destination</span>
        <i class="fa fa-map-marker-alt"></i>
    </div>

    <div class="options">
        <?php 
        $destinations2 = $mysqli->query("SELECT * FROM destinations");
        while($d2 = $destinations2->fetch_assoc()):
        ?>
        <div class="option" data-value="<?= $d2['name'] ?>">
            <?= $d2['name'] ?>
        </div>
        <?php endwhile; ?>
    </div>

    <input type="hidden" name="destination" id="destination-mobile">
</div>

            <!-- CHECKIN -->
            
            <div class="field">
                <label>Check-in</label>

                <div class="input-box">
                    <input type="text" id="checkin" name="start_date" readonly>
                    <i class="fa fa-calendar"></i>
                </div>
            </div>

            <!-- CHECKOUT -->
            <div class="field">
                <label>Check-out</label>

                <div class="input-box">
                    <input type="text" id="checkout" name="end_date" readonly>
                    <i class="fa fa-calendar"></i>
                </div>
            </div>

            <button class="search-btn">
                Search Resorts →
            </button>

        </form>

    </div>
</div>

<!-- SPECIAL OFFERS -->
<div class="section-header">

    <div class="title-left">
        <h3>
            Enjoy Special Resort Offers 
            <span class="view-all">View All</span>
        </h3>
    </div>

    <div class="nav-btns">
        <div class="nav-btn prev">
            <i class="fa fa-chevron-left"></i>
        </div>
        <div class="nav-btn next">
            <i class="fa fa-chevron-right"></i>
        </div>
    </div>

</div>

    <div class="swiper resortSwiper">
        <div class="swiper-wrapper">

            <?php while($row = $resorts->fetch_assoc()): ?>

<div class="swiper-slide">
    <a href="resort-details.php?id=<?= $row['id'] ?>">

        <div class="resort-card">

            <img src="assets/images/resort/<?= $row['image'] ?>" loading="lazy" decoding="async">

            <?php if($row['discount'] > 0): ?>
                <span class="discount"><?= $row['discount'] ?>%</span>
            <?php endif; ?>

            <div class="center-name">
                <?= $row['name'] ?>
            </div>

            <div class="location">
                <span class="loc-icon">
                    <img src="assets/images/location-icon.png" loading="lazy" decoding="async">
                </span>
                <span class="loc-text"><?= $row['location'] ?></span>
            </div>

        </div> <!-- ✅ MUST CLOSE -->

    </a>
</div> <!-- ✅ MUST CLOSE -->

            <?php endwhile; ?>

        </div>
    </div>

</section>

       

        <!-- PROMO GRID -->
        <div class="promo-grid">
            <?php while($p = $promos->fetch_assoc()): ?>
                <img src="uploads/<?= $p['image'] ?>" loading="lazy" decoding="async">
            <?php endwhile; ?>
        </div>

                            <!-- DESTINATION -->
        <section class="section">
            <h3>Popular Destinations</h3>

            <div class="swiper destSwiper">
                <div class="swiper-wrapper">

                    <?php while($d = $destinations->fetch_assoc()): ?>

                    <div class="swiper-slide">
                        <a href="search.php?destination=<?= urlencode($d['name']) ?>&start_date=<?= $today ?>&end_date=<?= $tomorrow ?>">

                            <div class="dest-card">
                                <img src="assets/images/destination/<?= $d['image'] ?>" loading="lazy" decoding="async">

                                <div class="dest-overlay">
                                    <h4><?= $d['name'] ?></h4>
                                </div>
                                
                            </div>

                        </a>
                    </div>

                    <?php endwhile; ?>

                </div>
            </div>
        </section>

<section class="promo-section">

    <div class="promo-grid">

        <!-- BANNER 1 -->
        <div class="promo-card">
            <img src="assets/images/resort/banner-1.png" alt="Easy Booking" loading="lazy" decoding="async">

            <div class="promo-overlay">
                <h3>EASY BOOKING SOLUTION</h3>
                <p>Book your resort instantly</p>
            </div>
        </div>

        <!-- BANNER 2 -->
        <div class="promo-card">
            <img src="assets/images/resort/banner-2.png" alt="Choose Room" loading="lazy" decoding="async">

            <div class="promo-overlay">
                <h3>CHOOSE YOUR OWN ROOM</h3>
                <p>In just one click</p>
            </div>
        </div>

    </div>

</section>

    </div>


   <!-- RIGHT SIDE FORM -->
<div class="right-form">

    <div class="modern-form">

        <h3>Find Your Perfect Resort In Saintmartin</h3>

        <form action="resort-details.php">

            <!-- DESTINATION -->
          <div class="custom-select">
    <div class="select-box">
        <span class="selected">Select Destination</span>
        <i class="fa fa-map-marker-alt"></i>
    </div>

    <div class="options">
        <?php 
        $destinations2 = $mysqli->query("SELECT * FROM destinations");
        while($d2 = $destinations2->fetch_assoc()):
        ?>
        <div class="option" data-value="<?= $d2['name'] ?>">
            <?= $d2['name'] ?>
        </div>
        <?php endwhile; ?>
    </div>

    <input type="hidden" name="destination" id="destination-desktop">
</div>

            <!-- CHECKIN -->
            
            <div class="field">
                <label>Check-in</label>

                <div class="input-box">
                    <input type="text" id="checkin" name="start_date" readonly>
                    <i class="fa fa-calendar"></i>
                </div>
            </div>

            <!-- CHECKOUT -->
            <div class="field">
                <label>Check-out</label>

                <div class="input-box">
                    <input type="text" id="checkout" name="end_date" readonly>
                    <i class="fa fa-calendar"></i>
                </div>
            </div>

            <button class="search-btn">
                Search Resorts →
            </button>

        </form>

    </div>

</div>





    </div>

</div>
<style>
   body{
    margin:0;
    font-family: 'Poppins', 'Hind Siliguri', sans-serif;
    color:#fff;
    overflow-x:hidden; /* ЁЯФе prevent horizontal scroll */
}

/* VIDEO BACKGROUND */
#bgVideo{
    position:fixed;
    width:100%;
    height:100%;
    object-fit:cover;
    z-index:-2;
}

.overlay-dark{
    position:fixed;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.5);
    z-index:-1;
}

/* GLASS EFFECT */
.glass{
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(15px);
    border-radius: 15px;
}
/* PROMO BANNER */
.promo-banner{
    position:relative;
    display:flex;
    justify-content:space-between;
    align-items:center;

    padding:20px 30px;
    border-radius:20px;

    background:linear-gradient(120deg,#2b8a8a,#3ec6c6);

    box-shadow:0 15px 40px rgba(0,0,0,0.3);

    transition:0.4s ease;
}

/* LEFT */



/* LEFT */
.promo-title{
    font-size:40px;
    font-weight:800;
    line-height:1.1;

    background:linear-gradient(to right,#fff,#dff6ff);
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;

    letter-spacing:1px;
}

/* SUB */
.promo-sub{
    font-size:14px;
    opacity:0.9;
}

/* RIGHT */
.promo-desc{
    font-size:14px;
    color:#555;
}

.promo-offer{
    font-size:30px;
    font-weight:800;
    color:#ff3d00;

    letter-spacing:1px;
}


/* RIGHT PANEL */
.promo-right{
    background:rgba(255,255,255,0.9);
    padding:20px 25px;
    border-radius:15px;

    text-align:right;

    transition:0.4s;
}
/* banner hover */
.promo-banner:hover{
    transform:translateY(-4px) scale(1.01);
    box-shadow:0 25px 60px rgba(0,0,0,0.4);
}

/* right box float */
.promo-banner:hover .promo-right{
    transform:translateY(-3px);
}

/* title motion */
.promo-banner:hover .promo-title{
    letter-spacing:2px;
}
/* shine layer */
.promo-shine{
    position:absolute;
    top:0;
    left:-75%;
    width:50%;
    height:100%;

    background:linear-gradient(
        120deg,
        transparent,
        rgba(255,255,255,0.4),
        transparent
    );

    transform:skewX(-20deg);
}

/* animate */
.promo-banner:hover .promo-shine{
    animation:shineMove 1.2s ease;
}

@keyframes shineMove{
    100%{
        left:125%;
    }
}
.promo-banner{
    animation:float 6s ease-in-out infinite;
}

@keyframes float{
    0%,100%{transform:translateY(0);}
    50%{transform:translateY(-3px);}
}
@media(max-width:768px){

    .promo-banner{
        flex-direction:column;
        align-items:center;
        justify-content:center;

        padding:20px 16px;
        border-radius:18px;

        text-align:center;
        gap:14px;

        background:linear-gradient(135deg,#2b8a8a,#3ec6c6);
    }

    /* LEFT TEXT */
    .promo-left{
        padding:0;
    }

    .promo-sub{
        font-size:12px;
        opacity:0.85;
    }

    .promo-title{
        font-size:28px;
        font-weight:800;
        line-height:1.2;
        margin-top:4px;
    }

    /* RIGHT BOX (DISCOUNT CARD) */
    .promo-right{
        width:100%;
        padding:16px;

        border-radius:14px;

        background:rgba(255,255,255,0.95);

        text-align:center;

        box-shadow:0 8px 25px rgba(0,0,0,0.15);
    }

    .promo-desc{
        font-size:13px;
        color:#444;
        margin-bottom:4px;
    }

    .promo-offer{
        font-size:24px;
        font-weight:800;
        color:#ff3d00;
    }

}
.promo-banner{
    animation:floatSoft 5s ease-in-out infinite;
}

@keyframes floatSoft{
    0%,100%{transform:translateY(0);}
    50%{transform:translateY(-4px);}
}
.promo-right{
    backdrop-filter: blur(10px);
}
.promo-title{
    font-family:'Hind Siliguri', sans-serif;
}



.promo-left{
    flex:1;
    padding:20px 30px;
    color:#fff;
}

.promo-left .small-text{
    font-size:14px;
    opacity:0.9;
}

.promo-left h2{
    font-family: 'Hind Siliguri', sans-serif;
    font-size:36px;
    font-weight:800;
    margin:5px 0 0;
    letter-spacing:0.5px;
}

/* RIGHT */
.promo-right{
    flex:1;
    background:#f4f4f4;
    padding:20px 30px;
    text-align:right;
}

.promo-right p{
    margin:0;
    font-size:14px;
    color:#444;
}

.promo-right h3{
    font-family: 'Hind Siliguri', sans-serif;
    margin:5px 0 0;
    font-size:28px;
    color:#e53935;
    font-weight:800;
    
}

/* =========================
   LAYOUT
========================= */
.main-container{
    display:flex;
    align-items:flex-start;
    gap:40px;
    padding:30px;
}

/* LEFT CONTENT */
.left-content{
    flex:1;
    min-width:0;
    
}
/* =========
  Form
  ================ */


/* FORM WRAPPER */
.right-form{
    width:420px;
    max-width:100%;

    position:sticky;
    top:100px; /* header height অনুযায়ী adjust করো */

    height:fit-content;
}

/* MAIN BOX */
.modern-form{
    padding:30px;
    border-radius:20px;

    background:rgba(255,255,255,0.08);
    backdrop-filter:blur(20px);

    box-shadow:0 20px 60px rgba(0,0,0,0.4);

    transition:0.4s;
}

/* TITLE */
.modern-form h3{
    font-size:20px;
    margin-bottom:25px;
    font-weight:700;
}

/* FIELD */
.field{
    margin-bottom:18px;
}

/* LABEL */
.field label{
    font-size:13px;
    color:#cdefff;
    margin-bottom:6px;
    display:block;
}

/* INPUT BOX */
.input-box{
    position:relative;
    width:100%;
    overflow:hidden; /* 🔥 MAIN FIX */
    border:1px solid rgba(255,255,255,0.1);
}

/* INPUT + SELECT */
.input-box input,
.input-box select{
    width:100%;
    max-width:100%; /* 🔥 IMPORTANT */
    box-sizing:border-box; /* 🔥 MUST */
    height:55px;

    border:none;
    outline:none;

    border-radius:14px;

    padding:0 45px 0 16px;

    background:rgba(255,255,255,0.2);
    color:#fff;

    font-size:15px;

    backdrop-filter:blur(10px);

    transition:0.3s;
}

/* HOVER */
.input-box input:hover,
.input-box select:hover{
    background:rgba(255,255,255,0.3);
}

/* FOCUS */
.input-box input:focus,
.input-box select:focus{
    background:rgba(255,255,255,0.35);
    box-shadow:0 0 0 2px rgba(0,198,255,0.4);
}
.input-box:focus-within{
    border:1px solid #00c6ff;
    box-shadow:0 0 15px rgba(0,198,255,0.3);
}
/* ICON */
.input-box i{
    position:absolute;
    right:14px;  
    top:50%;
    transform:translateY(-50%);
    
    font-size:13px;
    pointer-events:none;
}

/* SELECT FIX */
.input-box select{
    appearance:none;
    cursor:pointer;
}

/* OPTION STYLE */
.input-box select option{
    color:#222;
}

/* BUTTON */
.search-btn{
    width:100%;
    height:55px;

    border:none;
    border-radius:14px;

    background:linear-gradient(45deg,#00c6ff,#0072ff);

    color:#fff;
    font-weight:600;

    cursor:pointer;

    transition:0.3s;
}

/* BUTTON HOVER */
.search-btn:hover{
    transform:translateY(-2px);
    box-shadow:0 10px 30px rgba(0,0,0,0.4);
}

.custom-select{
    position:relative;
    width:100%;
    z-index:9999;
}

.select-box{
    height:55px;
    border-radius:14px;
    background:rgba(255,255,255,0.2);
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 16px;
    cursor:pointer;
    backdrop-filter:blur(10px);
}

.options{
    position:absolute;
    top:60px;
    width:100%;
    background:rgba(0,0,0,0.85);
    backdrop-filter:blur(20px);
    border-radius:12px;
    overflow:hidden;
    box-shadow:0 20px 50px rgba(0,0,0,0.6);
    opacity:0;
    pointer-events:none;
    transform:translateY(10px);
    transition:0.3s;
    z-index:999;
}

.custom-select.active .options{
    opacity:1;
    pointer-events:auto;
    transform:translateY(0);
}

/* option item */
.option{
    padding:12px 15px;
    cursor:pointer;
    color:#fff;
    transition:0.3s;
}

.option:hover{
    background:rgba(0,198,255,0.3);
    padding-left:20px;
}





/* =========================
   SWIPER FIX
========================= */
.section{
    overflow:hidden; /* ЁЯФе prevents swiper overflow */
}

.swiper{
    width:100%;
}

.swiper {
    width: 100%;
    padding: 60px 0;
}

.swiper-wrapper {
    display: flex; /* ЁЯФе main fix */
}



.swiper-slide{
    opacity:1;
    transform:scale(1);
    transition:0.4s ease;
}
/* =========================
   RESORT CARD
========================= */
/* swiper */
.section-header{
    display:flex;
    justify-content:space-between;
    align-items:center;

    margin-bottom:20px;
}

/* LEFT TITLE */
.title-left h3{
    margin:0;
    font-size:22px;
    font-weight:600;
}
.title-left h3{
    display:flex;
    align-items:center;
    gap:8px;
}
/* VIEW ALL */
.view-all{
    font-size:14px;
    color:#00c6ff;
    margin-left:8px;
    cursor:pointer;
}
.nav-btns{
    display:flex;
    gap:10px;
}

/* BUTTON */
.nav-btn{
    width:42px;
    height:42px;

    border-radius:50%;
    background:rgba(255,255,255,0.15);
    backdrop-filter: blur(12px);

    display:flex;
    align-items:center;
    justify-content:center;

    cursor:pointer;
    transition:all 0.3s ease;

    box-shadow:
        0 4px 15px rgba(0,0,0,0.25),
        inset 0 1px 2px rgba(255,255,255,0.2);
}

/* ICON */
.nav-btn i{
    font-size:14px;
    color:#fff;
    transition:0.3s;
}

/* HOVER */
.nav-btn:hover{
    background:#00c6ff;
    transform:translateY(-2px) scale(1.05);
}

/* ICON MOVE EFFECT */
.nav-btn:hover i{
    transform:scale(1.1);
}

/* CLICK */
.nav-btn:active{
    transform:scale(0.92);
}
.nav-btn:hover{
    box-shadow:
        0 0 15px rgba(0,198,255,0.6),
        0 4px 20px rgba(0,0,0,0.4);
}
.section-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
}
/* CARD */
.resort-card{
    position:relative;
    border-radius:18px;
    overflow:hidden;
    transition:0.4s ease;
    box-shadow:0 10px 30px rgba(0,0,0,0.3);
}

/* IMAGE */
.resort-card img{
    width:100%;
    height:230px;
    object-fit:cover;
    transition: transform 0.6s cubic-bezier(0.22,1,0.36,1);
}

/* HOVER ZOOM */
.resort-card:hover img{
    transform:scale(1.12);
}

/* DARK OVERLAY */
.resort-card::after{
    content:"";
    position:absolute;
    inset:0;
    background:linear-gradient(to top, rgba(0,0,0,0.7), transparent);
}

/* DISCOUNT */
.discount{
    position:absolute;
    top:10px;
    left:10px;

    background:#00c853;
    padding:5px 12px;

    border-radius:20px;
    font-size:13px;
    font-weight:600;

    z-index:2;
}

/* CENTER NAME 🔥 */
.center-name{
    position:absolute;
    top:50%;
    left:50%;
    transform:translate(-50%, -50%);

    font-size:20px;
    font-weight:700;
    color:#fff;

    text-align:center;
    white-space:nowrap;

    text-shadow:0 4px 20px rgba(0,0,0,0.9);

    z-index:2;
    transition:0.4s;
}

/* HOVER EFFECT ON NAME */
.resort-card:hover .center-name{
    transform:translate(-50%, -60%);
}

/* LOCATION (BOTTOM) */

.location{
    position:absolute;
    bottom:12px;
    left:12px;

    display:flex;
    align-items:center;
    gap:8px;

    background:rgba(0,0,0,0.5);
    backdrop-filter: blur(8px);

    padding:6px 10px;
    border-radius:20px;

    color:#fff;
    font-size:13px;

    z-index:2;
}

/* ICON CIRCLE */
.loc-icon{
    width:24px;
    height:24px;
    border-radius:50%;

    background:#00c6ff; /* 🔥 highlight */

    display:flex;
    align-items:center;
    justify-content:center;
}

.loc-icon img{
    width:12px;
    height:12px;
    filter:brightness(0) invert(1); /* white icon */
}

/* TEXT */
.loc-text{
    font-weight:500;
}

/* CARD HOVER LIFT */
.resort-card:hover{
    transform:translateY(-6px);
    box-shadow:0 20px 50px rgba(0,0,0,0.5);
}
.center-name{
    background:none;
    color:#fff;
}


.swiper {
    padding: 60px 0; 
}

.resortSwiper{
    width:100%;
    overflow:hidden;
}

/* =========================
   extra promo section
========================= */
/* SECTION */
.promo-section{
    margin:40px 0;
}

/* GRID */
.promo-grid{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:20px;
}

/* CARD */
.promo-card{
    position:relative;
    border-radius:20px;
    overflow:hidden;
    background:#fff;
    cursor:pointer;
    transition:0.5s ease;

    box-shadow:0 15px 40px rgba(0,0,0,0.3);
}

/* IMAGE */
.promo-card img{
   width:100%;
    height:auto;        /* ✅ full image */
    object-fit:contain;
    transition: transform 1s ease, filter 0.5s ease;
    
}
@media(max-width:768px){
    .promo-card{
        height:140px;
    }
}
/* OVERLAY */
.promo-overlay{
    position:absolute;
    inset:0;

    display:flex;
    flex-direction:column;
    justify-content:center;
    align-items:center;

    text-align:center;
     padding:15px;
    background:linear-gradient(
        to right,
        rgba(0,0,0,0.5),
        rgba(0,0,0,0.2)
    );

    color:#fff;

    opacity:1;
    transition:0.5s;
}

/* TEXT */
.promo-overlay h3{
    font-size:22px;
    font-weight:700;
    letter-spacing:1px;

    transform:translateY(20px);
    transition:0.4s;
}

.promo-overlay p{
    font-size:14px;
    margin-top:5px;

    transform:translateY(20px);
    transition:0.4s;
}

/* HOVER EFFECT 🔥 */
.promo-card:hover img{
    transform:scale(1.1);
    filter:brightness(0.7);
}

.promo-card:hover .promo-overlay{
    opacity:1;
}

.promo-card:hover .promo-overlay h3,
.promo-card:hover .promo-overlay p{
    transform:translateY(0);
}

/* FLOAT ANIMATION */
.promo-card{
    animation:floatBanner 6s ease-in-out infinite;
}
.promo-card::after{
    content:"";
    position:absolute;
    top:0;
    left:-75%;
    width:50%;
    height:100%;

    background:linear-gradient(
        120deg,
        transparent,
        rgba(255,255,255,0.4),
        transparent
    );

    transform:skewX(-20deg);
}

.promo-card:hover::after{
    animation:shine 1.2s;
}

@keyframes shine{
    100%{
        left:125%;
    }
}
@keyframes floatBanner{
    0%,100%{transform:translateY(0);}
    50%{transform:translateY(-5px);}
}
@media(max-width:768px){

    .promo-grid{
        grid-template-columns:1fr;
        gap:12px;
    }

    .promo-card{
        width:100%;
        height:160px; /* 🔥 fixed height = premium look */
        border-radius:16px;
    }

    .promo-card img{
        width:100%;
        height:100%;
        object-fit:cover; /* 🔥 FIX main */
    }

}



/* =========================
   DESTINATION CARD
========================= */
.dest-card{
    position:relative;
    border-radius:25px;
    overflow:hidden;
    transition:0.4s;
    box-shadow:0 10px 30px rgba(0,0,0,0.3);
}

.dest-card img{
    width:100%;
    height:320px;
    object-fit:cover;
    transition:0.6s;
}

/* HOVER ZOOM */
.dest-card:hover img{
    transform:scale(1.1);
    filter:brightness(1.1) contrast(1.05);
}

/* OVERLAY */
.dest-overlay{
    position:absolute;
    bottom:0;
    width:100%;
    padding:20px;

    background:linear-gradient(to top, rgba(0,0,0,0.85), transparent);
}

/* TITLE */
.dest-overlay h4{
    font-size:26px;
    font-weight:700;
    letter-spacing:1px;
    text-transform:uppercase;

    color:#fff;

    text-shadow:
        0 4px 15px rgba(0,0,0,0.9),
        0 2px 5px rgba(0,0,0,0.7);

    transform:translateY(10px);
    opacity:0.9;

    transition:0.4s ease;
}

/* HOVER TEXT ANIMATION */
.dest-card:hover .dest-overlay h4{
    transform:translateY(0);
    opacity:1;
}

/* BOTTOM LIGHT LINE */
.dest-overlay::after{
    content:"";
    position:absolute;
    bottom:0;
    left:0;
    width:100%;
    height:3px;

    background:linear-gradient(to right, transparent, #00c6ff, transparent);
    opacity:0.7;
}

/* SWIPER FIX */
.destSwiper .swiper-slide{
    width:260px !important;
}
.destSwiper .swiper-slide{
    opacity:0.5;
    transform:scale(0.85);
}

.destSwiper .swiper-slide-active{
    opacity:1;
    transform:scale(1);
}
/* PAGINATION */
.destSwiper .swiper-pagination{
    margin-top:15px;
    text-align:center;
}

.destSwiper .swiper-pagination-bullet{
    width:10px;
    height:10px;
    background:rgba(255,255,255,0.4);
    opacity:1;
    margin:0 5px !important;
    transition:0.3s;
}

.destSwiper .swiper-pagination-bullet-active{
    background:#00c6ff;
    width:22px;
    border-radius:10px;
}
/* =========================
   RESPONSIVE
========================= */
@media(max-width:1024px){
    .main-container{
        flex-direction:column;
    }

    .right-form{
        width:100%;
        position:relative;
        top:0;
    }
}

@media(max-width:768px){
    .search-box{
        width:100%;
    }
}
/* 🔥 HARD RESET */


@media(max-width:768px){

    .main-container{
        flex-direction:column;
    }

    .right-form{
        order:2; /* form will come after promo */
        width:100%;
    }

    .left-content{
        order:1;
    }

    .promo-banner{
        order:1;
    }


}
/* default */
.mobile-form{
    display:none;
}

/* desktop form */
.right-form{
    display:block;
}

/* 🔥 MOBILE */
@media(max-width:768px){

    /* ===== LAYOUT FIX ===== */
    .main-container{
        flex-direction:column;
        padding:12px;
        gap:20px;
    }

    .left-content{
        width:100%;
    }

    /* ===== FORM FIX ===== */
    .right-form{
        display:none;
    }

    .mobile-form{
        display:block;
        width:100%;
    }

    .modern-form{
        width:100%;
        padding:18px;
    }

    /* ===== PROMO ===== */
    .promo-banner{
        flex-direction:column;
        padding:16px;
        border-radius:16px;
    }

    .promo-title{
        font-size:24px;
    }

    /* ===== SWIPER FIX ===== */
    .resortSwiper{
        padding:10px 0;
    }

    .resortSwiper .swiper-slide{
        width:85% !important;
    }

    .resort-card img{
        height:170px;
    }

    /* center slide */
    .resortSwiper .swiper-wrapper{
        align-items:center;
    }

    /* ===== DESTINATION FIX ===== */
    .destSwiper{
        padding:20px 0;
    }

    .destSwiper .swiper-slide{
        width:200px !important;
    }

    .dest-card img{
        height:220px;
    }

    /* ===== PROMO GRID ===== */
    .promo-grid{
        grid-template-columns:1fr;
        gap:15px;
    }

    /* ===== TEXT SPACING ===== */
    .section-header{
        margin-bottom:10px;
    }

}
@media(max-width:768px){

    .main-container{
        padding:0; /* 🔥 remove side spacing */
    }

    .left-content{
        padding:0 12px; /* small safe padding */
    }

}

</style>
<?php include 'footer.php'; ?>


<script>
document.addEventListener("DOMContentLoaded", function() {
new Swiper(".resortSwiper", {
    slidesPerView: 1.2,
    spaceBetween: 15,
    centeredSlides: true,
    loop: true,

    navigation:{
        nextEl: ".next",
        prevEl: ".prev"
    },

    breakpoints:{
        768:{slidesPerView:2},
        1024:{slidesPerView:3}
    }
});

new Swiper(".destSwiper", {
    effect: "coverflow",
    centeredSlides: true,
    slidesPerView: "auto",
    loop: true,
    grabCursor: true,

    coverflowEffect: {
        rotate: 0,
        stretch: 0,
        depth: 150,
        modifier: 2,
        slideShadows: false,
    },

    autoplay:{
        delay: 2500,
        disableOnInteraction: false
    },

    pagination: {
        el: ".swiper-pagination",
        clickable: true,
    }
});
function formatDate(date){
    const options = { day:'2-digit', month:'short', year:'numeric' };
    return date.toLocaleDateString('en-GB', options);
}

const today = new Date();
const tomorrow = new Date();
tomorrow.setDate(today.getDate()+1);

document.getElementById("checkin").value = formatDate(today);
document.getElementById("checkout").value = formatDate(tomorrow);
flatpickr("#checkin", {
    dateFormat: "d M, Y",
    defaultDate: "today",
    minDate: "today"
});

flatpickr("#checkout", {
    dateFormat: "d M, Y",
    defaultDate: new Date().fp_incr(1),
    minDate: "today"
});
document.querySelectorAll(".custom-select").forEach(select => {

    const selectBox = select.querySelector(".select-box");
    const options = select.querySelectorAll(".option");
    const selected = select.querySelector(".selected");
    const hiddenInput = select.querySelector("input[type='hidden']");

    selectBox.onclick = () => {
        document.querySelectorAll(".custom-select").forEach(s => s.classList.remove("active"));
        select.classList.toggle("active");
    };

    options.forEach(opt=>{
        opt.onclick = () => {
            selected.innerText = opt.innerText;
            hiddenInput.value = opt.dataset.value;
            select.classList.remove("active");
        };
    });

});

/* close when click outside */
document.addEventListener("click", (e)=>{
    document.querySelectorAll(".custom-select").forEach(select=>{
        if(!select.contains(e.target)){
            select.classList.remove("active");
        }
    });
});
});
</script>
