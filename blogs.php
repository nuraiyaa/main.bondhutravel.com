<?php

$page_title = "Travel Blogs & Guides | Bondhu Travel";

$page_description = "Explore travel stories, tour guides, resort reviews and destination tips across Bangladesh with Bondhu Travel.";

$page_keywords = "bangladesh travel blog, tour guide bd, travel stories, saint martin guide, tanguar haor travel";

$page_image = "https://bondhutravel.com/assets/images/blog-cover.jpg";

include('head.php');

?>
<?php include('header.php'); ?>

<section class="blogs-hero">
    <div class="container">
        <h1>Bangladesh Travel Blogs & Guides</h1>
        <p>Discover experiences, tips and journeys from our travelers</p>

        <div class="blog-search">
            <input type="text" placeholder="Search blogs...">
        </div>
    </div>
</section>

<section class="blogs-section">
    <div class="container">

        <div class="blog-grid">

            <?php
            include('config/config.php');

            $query = "SELECT * FROM blogs 
                      WHERE status='active' 
                      ORDER BY created_at DESC";

            $result = mysqli_query($mysqli, $query);

            while($row = mysqli_fetch_assoc($result)) {
            ?>

            <div class="blog-card">

                <div class="blog-img">
                    <img 
src="assets/images/blog/<?php echo $row['image']; ?>" 
alt="<?php echo htmlspecialchars($row['title']); ?>"
loading="lazy">
                </div>

                <div class="blog-overlay"></div>

                <div class="blog-content">

                    <div class="blog-meta">
                        <span>📅 <?php echo date("d M Y", strtotime($row['created_at'])); ?></span>
                        <span>👤 <?php echo $row['author']; ?></span>
                    </div>

                    <h3><?php echo $row['title']; ?></h3>

                    <a href="blog-details.php?id=<?php echo $row['id']; ?>" class="blog-btn">
                        Read Story →
                    </a>

                </div>

            </div>

            <?php } ?>

        </div>

    </div>
</section>
<style>
    /* HERO */
.blogs-hero {
    padding: 120px 0 80px;
    text-align: center;
    background: linear-gradient(180deg, #ffffff, #f8f9fb);
}

.blogs-hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: 48px;
    margin-bottom: 10px;
}

.blogs-hero p {
    color: #666;
    margin-bottom: 20px;
}

/* SEARCH */
.blog-search input {
    width: 300px;
    max-width: 100%;
    padding: 12px 20px;
    border-radius: 30px;
    border: none;
    outline: none;
    background: rgba(0,0,0,0.05);
}

/* GRID */
.blog-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
}

/* CARD */
.blog-card {
    position: relative;
    height: 350px;
    border-radius: 20px;
    overflow: hidden;
    cursor: pointer;
}

/* IMAGE */
.blog-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: 0.6s;
}

/* DARK OVERLAY */
.blog-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.7), transparent);
}

/* CONTENT */
.blog-content {
    position: absolute;
    bottom: 0;
    padding: 20px;
    color: #fff;
}

/* META */
.blog-meta {
    font-size: 12px;
    margin-bottom: 8px;
    opacity: 0.8;
}

/* TITLE */
.blog-content h3 {
    font-size: 20px;
    margin-bottom: 10px;
}

/* BUTTON */
.blog-btn {
    display: inline-block;
    background: rgba(255,255,255,0.2);
    padding: 6px 14px;
    border-radius: 20px;
    text-decoration: none;
    color: #fff;
    font-size: 13px;
    backdrop-filter: blur(10px);
}

/* HOVER EFFECT */
.blog-card:hover img {
    transform: scale(1.1);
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

    .blogs-hero h1 {
        font-size: 30px;
    }
}
</style>
<?php include('footer.php'); ?>