<?php
include 'config/config.php';
include 'header.php';
?>

<section class="all-review-page">

    <!-- BACKGROUND GLOW -->
    <div class="review-bg-glow glow-1"></div>
    <div class="review-bg-glow glow-2"></div>

    <div class="container">

        <!-- HEADER -->
        <div class="review-page-head">

            <span class="review-tag">
                Traveler Memories
            </span>

            <h1>
                Explore Our <span>Customer Reviews</span>
            </h1>

            <p>
                Real experiences from travelers who explored resorts,
                boats and unforgettable destinations with Bondhu Travel.
            </p>

        </div>

        <!-- MASONRY GRID -->
        <div class="review-grid">

        <?php
        $query = mysqli_query($mysqli, "
        SELECT * FROM review_images
        ORDER BY id DESC
        ");

        while($row = mysqli_fetch_assoc($query)){
        ?>

            <div class="review-card reveal-review">

                <div class="review-img">

                    <img src="assets/images/reviews/<?php echo $row['image']; ?>">

                    <div class="review-overlay"></div>

                </div>

                <div class="review-content">

                    <div class="review-top">
                        <span>⭐ 5.0 Experience</span>
                    </div>

                    <h3>Bondhu Traveler</h3>

                    <p>
                        Trusted memories shared by our happy customer.
                    </p>

                </div>

            </div>

        <?php } ?>

        </div>

    </div>

</section>

<style>

/* =========================
ALL REVIEW PAGE
========================= */

.all-review-page{
    position:relative;
    padding:120px 5%;
    overflow:hidden;

    background:
    linear-gradient(
        to bottom,
        #f8fafc,
        #eef2f7
    );
}

/* GLOW */
.review-bg-glow{
    position:absolute;
    border-radius:50%;
    filter:blur(100px);
    z-index:0;
}

.glow-1{
    width:320px;
    height:320px;

    background:
    rgba(37,99,235,.15);

    top:0;
    right:-120px;
}

.glow-2{
    width:280px;
    height:280px;

    background:
    rgba(0,198,255,.12);

    bottom:0;
    left:-100px;
}

/* CONTAINER */
.container{
    position:relative;
    z-index:2;
}

/* HEADER */
.review-page-head{
    text-align:center;
    max-width:750px;
    margin:auto auto 70px;
}

.review-tag{
    display:inline-block;

    padding:10px 18px;

    border-radius:50px;

    background:
    rgba(37,99,235,.1);

    color:#2563eb;

    font-size:13px;
    font-weight:600;

    backdrop-filter:blur(10px);
}

.review-page-head h1{
    font-size:58px;
    line-height:1.15;

    margin:
    22px 0
    18px;

    color:#0f172a;
}

.review-page-head h1 span{

    background:
    linear-gradient(
        135deg,
        #2563eb,
        #00c6ff
    );

    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;
}

.review-page-head p{
    color:#64748b;
    font-size:16px;
    line-height:1.8;
}

/* MASONRY GRID */
.review-grid{

    columns:4 280px;
    column-gap:24px;
}

/* CARD */
.review-card{

    position:relative;

    break-inside:avoid;

    margin-bottom:24px;

    border-radius:28px;

    overflow:hidden;

    background:#fff;

    box-shadow:
    0 20px 60px rgba(0,0,0,.08);

    transition:
    transform .5s cubic-bezier(.22,1,.36,1),
    box-shadow .5s ease;
}

/* IMAGE */
.review-img{
    position:relative;
    overflow:hidden;
}

.review-img img{
    width:100%;
    display:block;

    transition:
    transform .8s ease;
}

/* OVERLAY */
.review-overlay{
    position:absolute;
    inset:0;

    background:
    linear-gradient(
        to top,
        rgba(0,0,0,.65),
        transparent 50%
    );

    opacity:.75;

    transition:.4s;
}

/* CONTENT */
.review-content{
    position:absolute;

    bottom:0;
    left:0;

    width:100%;

    padding:24px;

    color:#fff;

    z-index:2;
}

.review-top{
    margin-bottom:10px;
}

.review-top span{

    display:inline-block;

    padding:6px 12px;

    border-radius:30px;

    font-size:12px;
    font-weight:600;

    background:
    rgba(255,255,255,.18);

    backdrop-filter:blur(12px);
}

.review-content h3{
    font-size:22px;
    margin-bottom:6px;
}

.review-content p{
    font-size:14px;
    line-height:1.6;

    color:
    rgba(255,255,255,.82);
}

/* HOVER */
.review-card:hover{

    transform:
    translateY(-10px)
    scale(1.02);

    box-shadow:
    0 30px 80px rgba(0,0,0,.16);
}

.review-card:hover img{
    transform:scale(1.08);
}

.review-card:hover .review-overlay{
    opacity:1;
}

/* SCROLL ANIMATION */
.reveal-review{

    opacity:0;

    transform:
    translateY(80px)
    scale(.92);

    transition:
    all .9s cubic-bezier(.22,1,.36,1);
}

.reveal-review.active{

    opacity:1;

    transform:
    translateY(0)
    scale(1);
}

/* MOBILE */
@media(max-width:768px){

    .all-review-page{
        padding:90px 0 80px;
    }

    .review-page-head{
        padding:0 18px;
        margin-bottom:40px;
    }

    .review-page-head h1{
        font-size:38px;
    }

    .review-page-head p{
        font-size:14px;
    }

    .review-grid{
        columns:2 140px;
        column-gap:14px;

        padding:0 14px;
    }

    .review-card{
        border-radius:20px;
        margin-bottom:14px;
    }

    .review-content{
        padding:16px;
    }

    .review-content h3{
        font-size:16px;
    }

    .review-content p{
        font-size:12px;
    }

}

/* EXTRA SMALL */
@media(max-width:480px){

    .review-grid{
        columns:2 120px;
    }

}

</style>

<script>

/* REVIEW REVEAL */
const reviewReveal =
document.querySelectorAll('.reveal-review');

const reviewObserver =
new IntersectionObserver((entries)=>{

    entries.forEach(entry=>{

        if(entry.isIntersecting){

            entry.target.classList.add('active');

        }

    });

},{
    threshold:0.12
});

reviewReveal.forEach(el=>{

    reviewObserver.observe(el);

});

</script>

<?php include 'footer.php'; ?>