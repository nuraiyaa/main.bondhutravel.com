<?php
require_once('config/config.php');

$id = intval($_GET['id'] ?? 0);

$query  = "SELECT * FROM blogs WHERE id='$id' AND status='active'";
$result = mysqli_query($mysqli, $query);
$blog   = mysqli_fetch_assoc($result);

if(!$blog){
    $page_title = "Blog Not Found — Bondhu Travel";
} else {
    $page_title       = htmlspecialchars($blog['title']) . " — Bondhu Travel";
    $page_description = htmlspecialchars(substr(strip_tags($blog['content']), 0, 160));
    $page_image       = "https://bondhutravel.com/assets/images/blog/" . $blog['image'];
}

include('head.php');
include('header.php');
?>

<?php if(!$blog): ?>
<section style="min-height:60vh;display:flex;align-items:center;justify-content:center;text-align:center;padding:60px 20px;">
    <div>
        <i class="fas fa-file-slash" style="font-size:64px;color:#cbd5e1;margin-bottom:24px;display:block;"></i>
        <h2 style="font-size:28px;font-weight:800;color:#0f172a;margin:0 0 12px;">Blog Post Not Found</h2>
        <p style="color:#64748b;font-size:15px;margin:0 0 28px;">This article may have been removed or unpublished.</p>
        <a href="blogs.php" style="display:inline-flex;align-items:center;gap:8px;background:#2563eb;color:#fff;padding:13px 28px;border-radius:12px;text-decoration:none;font-weight:700;font-size:15px;">
            <i class="fas fa-arrow-left"></i> Back to Blogs
        </a>
    </div>
</section>
<?php include('footer.php'); ?>
<?php exit; ?>
<?php endif; ?>

<style>
/* ============ BLOG DETAIL STYLES ============ */

/* HERO */
.bd-hero {
    position: relative;
    height: 72vh;
    min-height: 420px;
    overflow: hidden;
}
.bd-hero img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 8s ease;
}
.bd-hero:hover img { transform: scale(1.04); }
.bd-hero-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(8,10,18,.92) 0%, rgba(8,10,18,.45) 50%, rgba(8,10,18,.15) 100%);
}
.bd-hero-content {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 50px 5%;
    color: #fff;
    max-width: 860px;
}
.bd-hero-category {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: rgba(37,99,235,.85);
    backdrop-filter: blur(10px);
    color: #fff;
    padding: 6px 18px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 18px;
}
.bd-hero-content h1 {
    font-size: clamp(22px, 4vw, 42px);
    font-weight: 800;
    line-height: 1.25;
    margin: 0 0 18px;
    text-shadow: 0 2px 15px rgba(0,0,0,.4);
    font-family: 'Poppins', sans-serif;
}
.bd-hero-meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    font-size: 14px;
    opacity: .88;
}
.bd-hero-meta span {
    display: flex;
    align-items: center;
    gap: 7px;
}

/* SHARE BAR */
.bd-share {
    background: #fff;
    border-bottom: 1px solid #e2e8f0;
    padding: 14px 5%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    position: sticky;
    top: 0;
    z-index: 90;
    box-shadow: 0 2px 12px rgba(0,0,0,.05);
}
.bd-share-label {
    font-size: 13.5px;
    font-weight: 700;
    color: #334155;
    display: flex;
    align-items: center;
    gap: 8px;
}
.bd-share-btns { display: flex; gap: 8px; }
.sd-btn {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    cursor: pointer;
    transition: .25s;
    font-size: 14px;
    border: none;
    text-decoration: none;
}
.sd-btn:hover { transform: scale(1.15); box-shadow: 0 6px 18px rgba(0,0,0,.2); }
.sd-fb { background: #1877f2; }
.sd-tw { background: #000; }
.sd-wa { background: #25d366; }
.sd-ln { background: #0077b5; }
.sd-copy { background: #f59e0b; }

/* MAIN LAYOUT */
.bd-layout {
    max-width: 1200px;
    margin: 0 auto;
    padding: 60px 5%;
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 50px;
    align-items: start;
}
@media(max-width:900px) {
    .bd-layout { grid-template-columns: 1fr; gap: 40px; padding: 40px 4%; }
}

/* ARTICLE */
.bd-article {
    background: #fff;
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 4px 24px rgba(0,0,0,.06);
    border: 1px solid #e2e8f0;
}
.bd-article-body {
    padding: 40px;
}
@media(max-width:600px){ .bd-article-body { padding: 24px 20px; } }
.bd-article-body .blog-content {
    font-size: 16.5px;
    line-height: 1.9;
    color: #374151;
    font-family: 'Poppins', sans-serif;
}
.bd-article-body .blog-content p { margin: 0 0 22px; }
.bd-article-body .blog-content h2,
.bd-article-body .blog-content h3 {
    font-weight: 800;
    color: #0f172a;
    margin: 32px 0 14px;
    line-height: 1.35;
}
.bd-article-body .blog-content ul,
.bd-article-body .blog-content ol {
    margin: 0 0 20px 22px;
}
.bd-article-body .blog-content li { margin-bottom: 10px; }
.bd-article-body .blog-content img {
    width: 100%;
    border-radius: 16px;
    margin: 20px 0;
}
.bd-article-body .blog-content blockquote {
    border-left: 4px solid #2563eb;
    background: rgba(37,99,235,.05);
    margin: 28px 0;
    padding: 20px 24px;
    border-radius: 0 16px 16px 0;
    font-style: italic;
    color: #1e293b;
    font-size: 17px;
}

/* AUTHOR CARD */
.bd-author {
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 24px 40px;
    border-top: 1px solid #f1f5f9;
    background: #f8fafc;
}
.bd-author-avatar {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    font-weight: 800;
    flex-shrink: 0;
}
.bd-author-info p { margin: 0 0 3px; font-weight: 700; font-size: 15px; color: #0f172a; }
.bd-author-info span { font-size: 13px; color: #64748b; }

/* SIDEBAR */
.bd-sidebar { display: flex; flex-direction: column; gap: 24px; }
.bd-widget {
    background: #fff;
    border-radius: 20px;
    padding: 24px;
    box-shadow: 0 4px 18px rgba(0,0,0,.06);
    border: 1px solid #e2e8f0;
}
.bd-widget-title {
    font-size: 15px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 18px;
    padding-bottom: 12px;
    border-bottom: 2px solid #f1f5f9;
    display: flex;
    align-items: center;
    gap: 10px;
}
.bd-widget-title i { color: #2563eb; }

/* RELATED POSTS */
.related-post {
    display: flex;
    gap: 14px;
    padding: 12px 0;
    border-bottom: 1px solid #f1f5f9;
    text-decoration: none;
    transition: .2s;
    align-items: center;
}
.related-post:last-child { border-bottom: none; padding-bottom: 0; }
.related-post:hover .rp-title { color: #2563eb; }
.related-post img {
    width: 76px;
    height: 60px;
    object-fit: cover;
    border-radius: 12px;
    flex-shrink: 0;
    border: 2px solid #e0f2fe;
}
.rp-info { flex: 1; }
.rp-title {
    font-size: 13.5px;
    font-weight: 700;
    color: #1e293b;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    margin: 0 0 5px;
    transition: color .2s;
}
.rp-date { font-size: 12px; color: #94a3b8; }

/* BACK BTN */
.bd-back-btn {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    background: #fff;
    color: #334155;
    padding: 11px 22px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    border: 1px solid #e2e8f0;
    transition: .2s;
    box-shadow: 0 2px 8px rgba(0,0,0,.05);
}
.bd-back-btn:hover { background: #f1f5f9; transform: translateX(-3px); }

/* TOAST */
.copy-toast {
    position: fixed;
    bottom: 28px;
    left: 50%;
    transform: translateX(-50%) translateY(80px);
    background: #0f172a;
    color: #fff;
    padding: 13px 26px;
    border-radius: 40px;
    font-size: 14px;
    font-weight: 600;
    z-index: 9999;
    transition: .4s;
    opacity: 0;
    box-shadow: 0 10px 28px rgba(0,0,0,.3);
}
.copy-toast.show { transform: translateX(-50%) translateY(0); opacity: 1; }
</style>

<!-- HERO SECTION -->
<section class="bd-hero">
    <img src="assets/images/blog/<?php echo htmlspecialchars($blog['image']); ?>"
         alt="<?php echo htmlspecialchars($blog['title']); ?>">
    <div class="bd-hero-overlay"></div>
    <div class="bd-hero-content">
        <div class="bd-hero-category">
            <i class="fas fa-compass"></i> Travel Story
        </div>
        <h1><?php echo htmlspecialchars($blog['title']); ?></h1>
        <div class="bd-hero-meta">
            <span><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($blog['author']); ?></span>
            <span><i class="far fa-calendar-alt"></i>
                <?php echo !empty($blog['created_at']) ? date("d M Y", strtotime($blog['created_at'])) : date("d M Y"); ?>
            </span>
            <span><i class="fas fa-clock"></i>
                <?php echo ceil(str_word_count(strip_tags($blog['content'])) / 200); ?> min read
            </span>
        </div>
    </div>
</section>

<!-- STICKY SHARE BAR -->
<div class="bd-share">
    <div class="bd-share-label">
        <i class="fas fa-share-nodes" style="color:#2563eb;"></i> Share this story
    </div>
    <div class="bd-share-btns">
        <a id="fbShare" class="sd-btn sd-fb" title="Facebook" target="_blank"><i class="fab fa-facebook-f"></i></a>
        <a id="twShare" class="sd-btn sd-tw" title="Twitter / X" target="_blank"><i class="fab fa-x-twitter"></i></a>
        <a id="waShare" class="sd-btn sd-wa" title="WhatsApp" target="_blank"><i class="fab fa-whatsapp"></i></a>
        <a id="lnShare" class="sd-btn sd-ln" title="LinkedIn" target="_blank"><i class="fab fa-linkedin-in"></i></a>
        <button id="copyBtn" class="sd-btn sd-copy" title="Copy Link"><i class="fas fa-link"></i></button>
        <a href="blogs.php" class="bd-back-btn" style="border-radius:30px;font-size:13px;padding:9px 18px;">
            <i class="fas fa-arrow-left"></i> All Blogs
        </a>
    </div>
</div>

<!-- MAIN LAYOUT -->
<div class="bd-layout">

    <!-- ARTICLE -->
    <article class="bd-article">
        <div class="bd-article-body">
            <div class="blog-content">
                <?php echo nl2br(htmlspecialchars($blog['content'])); ?>
            </div>
        </div>
        <!-- AUTHOR FOOTER -->
        <div class="bd-author">
            <div class="bd-author-avatar">
                <?php echo strtoupper(substr($blog['author'], 0, 1)); ?>
            </div>
            <div class="bd-author-info">
                <p><?php echo htmlspecialchars($blog['author']); ?></p>
                <span>Travel Writer · Bondhu Travel</span>
            </div>
        </div>
    </article>

    <!-- SIDEBAR -->
    <aside class="bd-sidebar">

        <!-- RELATED POSTS WIDGET -->
        <div class="bd-widget">
            <h3 class="bd-widget-title"><i class="fas fa-newspaper"></i> Related Posts</h3>
            <?php
            $rel = mysqli_query($mysqli, "SELECT * FROM blogs WHERE status='active' AND id != '$id' ORDER BY RAND() LIMIT 5");
            $relCount = 0;
            while($r = mysqli_fetch_assoc($rel)):
                $relCount++;
            ?>
            <a href="blog-details.php?id=<?php echo $r['id']; ?>" class="related-post">
                <img src="assets/images/blog/<?php echo htmlspecialchars($r['image']); ?>"
                     onerror="this.onerror=null;this.src='assets/images/default.jpg';"
                     alt="<?php echo htmlspecialchars($r['title']); ?>">
                <div class="rp-info">
                    <div class="rp-title"><?php echo htmlspecialchars($r['title']); ?></div>
                    <div class="rp-date"><i class="far fa-calendar-alt"></i> <?php echo date("d M Y", strtotime($r['created_at'])); ?></div>
                </div>
            </a>
            <?php endwhile; ?>
            <?php if($relCount === 0): ?>
            <p style="color:#94a3b8;font-size:14px;text-align:center;padding:16px 0;">No related posts yet.</p>
            <?php endif; ?>
        </div>

        <!-- QUICK LINKS WIDGET -->
        <div class="bd-widget">
            <h3 class="bd-widget-title"><i class="fas fa-compass"></i> Explore More</h3>
            <div style="display:flex;flex-direction:column;gap:10px;">
                <a href="trips.php" style="display:flex;align-items:center;gap:12px;padding:12px 14px;background:#f8fafc;border-radius:12px;text-decoration:none;color:#1e293b;font-weight:600;font-size:14px;border:1px solid #e2e8f0;transition:.2s;" onmouseover="this.style.background='#eff6ff'" onmouseout="this.style.background='#f8fafc'">
                    <i class="fas fa-route" style="color:#2563eb;width:18px;text-align:center;"></i> View All Trips
                </a>
                <a href="boats.php" style="display:flex;align-items:center;gap:12px;padding:12px 14px;background:#f8fafc;border-radius:12px;text-decoration:none;color:#1e293b;font-weight:600;font-size:14px;border:1px solid #e2e8f0;transition:.2s;" onmouseover="this.style.background='#eff6ff'" onmouseout="this.style.background='#f8fafc'">
                    <i class="fas fa-ship" style="color:#2563eb;width:18px;text-align:center;"></i> House Boats
                </a>
                <a href="resorts.php" style="display:flex;align-items:center;gap:12px;padding:12px 14px;background:#f8fafc;border-radius:12px;text-decoration:none;color:#1e293b;font-weight:600;font-size:14px;border:1px solid #e2e8f0;transition:.2s;" onmouseover="this.style.background='#eff6ff'" onmouseout="this.style.background='#f8fafc'">
                    <i class="fas fa-hotel" style="color:#2563eb;width:18px;text-align:center;"></i> Resort Stays
                </a>
                <a href="blogs.php" style="display:flex;align-items:center;gap:12px;padding:12px 14px;background:#f8fafc;border-radius:12px;text-decoration:none;color:#1e293b;font-weight:600;font-size:14px;border:1px solid #e2e8f0;transition:.2s;" onmouseover="this.style.background='#eff6ff'" onmouseout="this.style.background='#f8fafc'">
                    <i class="fas fa-blog" style="color:#2563eb;width:18px;text-align:center;"></i> All Blog Posts
                </a>
            </div>
        </div>

    </aside>
</div>

<!-- COPY TOAST -->
<div class="copy-toast" id="copyToast">✅ Link copied to clipboard!</div>

<script>
const pageUrl  = encodeURIComponent(window.location.href);
const pageText = encodeURIComponent(document.title);

document.getElementById("fbShare").href = `https://www.facebook.com/sharer/sharer.php?u=${pageUrl}`;
document.getElementById("twShare").href = `https://twitter.com/intent/tweet?url=${pageUrl}&text=${pageText}`;
document.getElementById("waShare").href = `https://api.whatsapp.com/send?text=${pageText}%20${pageUrl}`;
document.getElementById("lnShare").href = `https://www.linkedin.com/sharing/share-offsite/?url=${pageUrl}`;

document.getElementById("copyBtn").addEventListener('click', () => {
    navigator.clipboard.writeText(window.location.href).then(() => {
        const t = document.getElementById('copyToast');
        t.classList.add('show');
        setTimeout(() => t.classList.remove('show'), 2500);
    });
});
</script>

<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "Article",
    "headline": "<?= htmlspecialchars($blog['title']) ?>",
    "image": "https://bondhutravel.com/assets/images/blog/<?= $blog['image'] ?>",
    "author": {
        "@type": "Person",
        "name": "<?= htmlspecialchars($blog['author']) ?>"
    },
    "publisher": {
        "@type": "Organization",
        "name": "Bondhu Travel"
    },
    "datePublished": "<?= $blog['created_at'] ?>"
}
</script>

<?php include('footer.php'); ?>