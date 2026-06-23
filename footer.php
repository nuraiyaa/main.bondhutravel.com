<footer class="site-footer">
    <div class="container footer-container">

        <!-- Logo & About -->
        <div class="footer-col">
            <h2 class="footer-logo">Bondhu Travel</h2>
            <p>Your trusted travel partner for resorts, boats & trips. Explore Bangladesh with comfort and style.</p>
        </div>

        <!-- Discover -->
        <div class="footer-col">
            <h3>Discover</h3>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About Us</a></li>
                <li><a href="contact.php">Contact Us</a></li>
                <li><a href="refund.php">Refund Policy</a></li>
                <li><a href="terms.php">Terms & Conditions</a></li>
                <li><a href="privacy.php">Privacy Policy</a></li>
                <li><a href="admin_login.php">Admin Login</a></li>
            </ul>
        </div>

        <!-- Services -->
        <div class="footer-col">
            <h3>Services</h3>
            <ul>
                <li><a href="resorts.php">Resorts</a></li>
                <li><a href="boats.php">Boats</a></li>
                <li><a href="trips.php">Trips</a></li>
            </ul>
        </div>

        <!-- Contact -->
        <div class="footer-col">
            <h3>Contact</h3>
            <p>📍 আবেদিন মার্কেট, ২য় তলা, দোকান নং -১ শনিরআকরা মোড়, যাত্রাবাড়ী, ঢাকা।</p>
            <p>📞 +08801816-974779</p>
            <p>✉️ support@bondhutravel.com</p>

            <div class="socials">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-whatsapp"></i></a>
            </div>
        </div>

        <!-- Payment -->
        <div class="footer-col">
            <h3>Payment Methods</h3>
            <div class="payments">
                <img src="assets/images/bkash.webp" alt="bKash">
                <img src="assets/images/nagad.webp" alt="Nagad">
                <img src="assets/images/visa.webp" alt="Visa">
                <img src="assets/images/mastercard.webp" alt="Mastercard">
            </div>
        </div>

    </div>

    <!-- Bottom -->
    <div class="footer-bottom">
    <p class="copyright">
        &copy; <?php echo date('Y'); ?> Bondhu Travel. All Rights Reserved.
    </p>

    <p class="dev-credit">
        Crafted by 
        <a href="https://facebook.com/webbee" target="_blank" class="agency">Web Bee</a> 
        ✦ Developer 
        <a href="https://yourdeveloperwebsite.com" target="_blank" class="developer">Nur Hossan</a>
    </p>

    <p class="dev-contact">
        📞 01850211813
    </p>
</div>
    <style> 
    .site-footer {
    background: #0f172a;
    color: #cbd5e1;
    padding-top: 60px;
    font-family: 'Poppins', sans-serif;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 40px;
    box-sizing: border-box;
}

.footer-col h3 {
    color: #fff;
    margin-bottom: 15px;
    font-size: 18px;
}

.footer-logo {
    color: #fff;
    font-size: 24px;
    margin-bottom: 10px;
}

.footer-col p {
    font-size: 14px;
    line-height: 1.6;
}

.footer-col ul {
    list-style: none;
    padding: 0;
}

.footer-col ul li {
    margin-bottom: 10px;
}

.footer-col ul li a {
    text-decoration: none;
    color: #cbd5e1;
    transition: 0.3s;
}

.footer-col ul li a:hover {
    color: #38bdf8;
    padding-left: 5px;
}

/* Social Icons */
.socials {
    margin-top: 10px;
}

.socials a {
    display: inline-block;
    margin-right: 10px;
    color: #fff;
    background: #1e293b;
    padding: 8px;
    border-radius: 50%;
    transition: 0.3s;
}

.socials a:hover {
    background: #38bdf8;
}

/* Payment */
.payments img {
    width: 50px;
    margin: 5px;
    background: #fff;
    padding: 5px;
    border-radius: 6px;
}

/* Bottom */
.footer-bottom {
    text-align: center;
    padding: 20px 0;
    border-top: 1px solid #1e293b;
    margin-top: 40px;
    font-size: 14px;
}
.footer-bottom {
    text-align: center;
    padding: 25px 0;
    border-top: 1px solid rgba(255,255,255,0.08);
    margin-top: 50px;
    font-size: 14px;
    background: linear-gradient(to top, rgba(255,255,255,0.02), transparent);
}

/* Copyright */
.footer-bottom .copyright {
    color: #94a3b8;
    margin-bottom: 8px;
}

/* Dev Credit */
.dev-credit {
    font-size: 13px;
    color: #64748b;
    letter-spacing: 0.3px;
}

/* Links */
.dev-credit a {
    text-decoration: none;
    font-weight: 600;
    position: relative;
    transition: 0.3s;
}

/* Agency style */
.dev-credit .agency {
    color: #38bdf8;
}

/* Developer style */
.dev-credit .developer {
    color: #facc15;
}

/* Hover glow effect */
.dev-credit a:hover {
    transform: translateY(-1px);
    text-shadow: 0 0 8px rgba(255,255,255,0.3);
}

/* underline animation */
.dev-credit a::after {
    content: '';
    position: absolute;
    left: 0;
    bottom: -2px;
    width: 0%;
    height: 1px;
    background: currentColor;
    transition: 0.3s;
}

.dev-credit a:hover::after {
    width: 100%;
}

/* Contact */
.dev-contact {
    margin-top: 6px;
    font-size: 12px;
    color: #94a3b8;
    opacity: 0.8;
}
/* Responsive */
@media(max-width: 992px) {
    .footer-container {
        grid-template-columns: repeat(3, 1fr);
        gap: 30px;
    }
}

@media(max-width: 768px) {
    .footer-container {
        grid-template-columns: repeat(2, 1fr);
        gap: 25px;
    }
    .footer-col:first-child {
        grid-column: span 2;
    }
}

@media(max-width: 576px) {
    .footer-container {
        grid-template-columns: 1fr;
        text-align: center;
        gap: 25px;
    }
    .footer-col:first-child {
        grid-column: span 1;
    }
    .socials {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-top: 15px;
    }
    .socials a {
        margin: 0;
    }
    .payments {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }
    .payments img {
        margin: 0;
    }
}
    </style>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 1200,
            once: true
        });
    </script>
</footer>