<?php
include 'config/config.php';
include 'head.php';
include 'header.php';

// Fetch active testimonials
$result = $mysqli->query("SELECT * FROM reviews WHERE status='active' ORDER BY id DESC");
?>

<!-- GOOGLE FONTS & FA -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<section class="reviews-page-section">
    <!-- BACKGROUND BLOW EFFECTS -->
    <div class="bg-glow glow-1"></div>
    <div class="bg-glow glow-2"></div>

    <div class="container" style="max-width: 1200px; margin: 0 auto; padding: 0 20px; position: relative; z-index: 2;">
        
        <!-- HEADER -->
        <div class="reviews-header">
            <span class="sub-title">Traveler Testimonials</span>
            <h1>What Our <span>Travelers</span> Say</h1>
            <p>Read the real stories and verified travel experiences from adventurers who explored Tanguar Haor houseboats, premium resorts, and tour packages with Bondhu Travel.</p>
        </div>

        <!-- MASONRY GRID -->
        <div class="reviews-masonry-grid">
            <?php 
            if ($result && $result->num_rows > 0):
                while($row = $result->fetch_assoc()): 
            ?>
                <div class="testimonial-card">
                    <div class="card-header">
                        <div class="user-profile">
                            <img src="assets/images/reviews/<?= htmlspecialchars($row['image']) ?>" onerror="this.onerror=null;this.src='assets/images/default.jpg';">
                            <div>
                                <h3><?= htmlspecialchars($row['name']) ?></h3>
                                <span class="role-desc"><?= htmlspecialchars($row['role']) ?></span>
                            </div>
                        </div>
                        <div class="rating-stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                    <div class="card-body">
                        <span class="quote-mark">“</span>
                        <p><?= nl2br(htmlspecialchars($row['review'])) ?></p>
                    </div>
                </div>
            <?php 
                endwhile;
            else:
            ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 50px 0; color: #64748b;">
                    <i class="fas fa-comment-slash" style="font-size: 40px; margin-bottom: 15px;"></i>
                    <p>No traveler reviews found at the moment.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- STYLES -->
<style>
    .reviews-page-section {
        position: relative;
        padding: 120px 0 80px 0;
        background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
        overflow: hidden;
    }

    /* Background glow overlays */
    .bg-glow {
        position: absolute;
        border-radius: 50%;
        filter: blur(120px);
        z-index: 1;
        pointer-events: none;
    }

    .glow-1 {
        width: 350px;
        height: 350px;
        background: rgba(255, 122, 0, 0.08);
        top: 10%;
        right: -100px;
    }

    .glow-2 {
        width: 300px;
        height: 300px;
        background: rgba(0, 168, 181, 0.06);
        bottom: 15%;
        left: -80px;
    }

    /* HEADER */
    .reviews-header {
        text-align: center;
        max-width: 700px;
        margin: 0 auto 60px auto;
    }

    .reviews-header .sub-title {
        color: #ff7a00;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 2px;
        display: inline-block;
        margin-bottom: 10px;
        background: rgba(255, 122, 0, 0.08);
        padding: 5px 14px;
        border-radius: 20px;
        border: 1px solid rgba(255, 122, 0, 0.1);
    }

    .reviews-header h1 {
        font-size: 42px;
        font-weight: 800;
        color: #0f172a;
        margin: 10px 0 15px 0;
        letter-spacing: -1px;
    }

    .reviews-header h1 span {
        background: linear-gradient(135deg, #ff7a00, #ff5500);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .reviews-header p {
        font-size: 15.5px;
        color: #64748b;
        line-height: 1.7;
        margin: 0;
    }

    @media (max-width: 768px) {
        .reviews-header h1 { font-size: 32px; }
        .reviews-header p { font-size: 14px; }
    }

    /* MASONRY GRID LAYOUT */
    .reviews-masonry-grid {
        columns: 3 320px;
        column-gap: 24px;
        width: 100%;
    }

    @media(max-width: 768px) {
        .reviews-masonry-grid {
            columns: 1 100%;
        }
    }

    /* TESTIMONIAL CARD */
    .testimonial-card {
        break-inside: avoid;
        margin-bottom: 24px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 24px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.03);
        transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        display: inline-block;
        width: 100%;
        box-sizing: border-box;
    }

    .testimonial-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 15px 35px rgba(15, 23, 42, 0.08);
        border-color: #ff7a00;
    }

    .testimonial-card .card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
        gap: 10px;
        flex-wrap: wrap;
    }

    .testimonial-card .user-profile {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .testimonial-card .user-profile img {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #ff7a00;
        box-shadow: 0 4px 8px rgba(255, 122, 0, 0.1);
    }

    .testimonial-card .user-profile h3 {
        margin: 0;
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
    }

    .testimonial-card .user-profile .role-desc {
        font-size: 12px;
        color: #64748b;
        font-weight: 600;
        display: block;
        margin-top: 2px;
    }

    .testimonial-card .rating-stars {
        color: #ffb800;
        font-size: 11px;
        display: flex;
        gap: 2px;
        margin-top: 4px;
    }

    .testimonial-card .card-body {
        position: relative;
        padding-top: 10px;
    }

    .testimonial-card .quote-mark {
        font-size: 40px;
        color: rgba(255, 122, 0, 0.12);
        font-family: Georgia, serif;
        position: absolute;
        top: -10px;
        left: -5px;
        line-height: 1;
        pointer-events: none;
    }

    .testimonial-card .card-body p {
        margin: 0;
        font-size: 14px;
        line-height: 1.65;
        color: #475569;
        text-indent: 10px;
        position: relative;
        z-index: 2;
    }
</style>

<?php include 'footer.php'; ?>
