<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<?php

$page_title = $page_title ?? "Bondhu Travel - Explore Bangladesh";

$page_description = $page_description ?? "Book tours, resorts, boats and travel packages across Bangladesh with Bondhu Travel.";

$page_keywords = $page_keywords ?? "Bangladesh tour, travel agency, resort booking, boat booking, Cox's Bazar tour";

$page_image = $page_image ?? "https://bondhutravel.com/assets/images/promo.png";

$page_url = "https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

?>

<title><?= htmlspecialchars($page_title) ?></title>

<meta name="description" content="<?= htmlspecialchars($page_description) ?>">

<meta name="keywords" content="<?= htmlspecialchars($page_keywords) ?>">

<meta name="robots" content="index, follow">

<link rel="canonical" href="<?= $page_url ?>">

<!-- Open Graph -->
<meta property="og:type" content="website">
<meta property="og:title" content="<?= htmlspecialchars($page_title) ?>">
<meta property="og:description" content="<?= htmlspecialchars($page_description) ?>">
<meta property="og:image" content="<?= htmlspecialchars($page_image) ?>">
<meta property="og:url" content="<?= $page_url ?>">
<meta property="og:site_name" content="Bondhu Travel">

<!-- Twitter -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= htmlspecialchars($page_title) ?>">
<meta name="twitter:description" content="<?= htmlspecialchars($page_description) ?>">
<meta name="twitter:image" content="<?= htmlspecialchars($page_image) ?>">
<!-- Favicon -->
<link rel="icon" type="image/png" href="/assets/logo.png">

<!-- CSS -->
<link rel="stylesheet" href="style.css">
<link rel="preload" href="assets/css/home.css" as="style">
<link rel="stylesheet" href="assets/css/home.css">

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<!-- Swiper -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>

<!-- Flatpickr -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<!-- AOS -->
<link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet">

<!-- Font Awesome -->
<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/MotionPathPlugin.min.js" defer></script>
<script type="application/ld+json">
{
"@context":"https://schema.org",
"@type":"TravelAgency",
"name":"Bondhu Travel",
"url":"https://bondhutravel.com",
"logo":"https://bondhutravel.com/assets/images/logo.png",
"description":"Best travel agency in Bangladesh for tours, resorts and house boats.",
"address":{
"@type":"PostalAddress",
"addressCountry":"BD"
},
"sameAs":[
"https://facebook.com/bondhutravel"
]
}
</script>
</head>