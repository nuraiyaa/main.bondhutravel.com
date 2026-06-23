<?php

header("Content-Type: application/xml; charset=utf-8");

include('config/config.php');

echo '<?xml version="1.0" encoding="UTF-8"?>';

?>

<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">

<url>
<loc>https://bondhutravel.com/</loc>
<priority>1.0</priority>
</url>

<?php

$query = mysqli_query($mysqli, "SELECT * FROM blogs WHERE status='active'");

while($row = mysqli_fetch_assoc($query)) {

$url = "https://bondhutravel.com/blog-details.php?id=".$row['id'];

?>

<url>
<loc><?= $url ?></loc>
<lastmod><?= date('Y-m-d') ?></lastmod>
<priority>0.8</priority>
</url>

<?php } ?>

</urlset>