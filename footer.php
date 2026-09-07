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
    <!-- FLOATING WHATSAPP BUTTON -->
    <div class="whatsapp-float-container">
        <a href="https://wa.me/8801816974779?text=Hello%20Bondhu%20Travel!%20I%20would%20like%20to%20query%20about%20your%20travel%20packages." target="_blank" class="whatsapp-float-btn" title="Chat with Us on WhatsApp" aria-label="WhatsApp Chat">
            <div class="whatsapp-pulse-ring"></div>
            <div class="whatsapp-icon-box">
                <i class="fab fa-whatsapp"></i>
            </div>
            <span class="whatsapp-tooltip">Chat with Us on WhatsApp</span>
        </a>
    </div>

    <style> 
    /* FLOATING WHATSAPP BUTTON STYLES */
    .whatsapp-float-container {
        position: fixed;
        bottom: 25px;
        right: 25px;
        z-index: 99999;
        user-select: none;
    }

    .whatsapp-float-btn {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #25D366 0%, #128C7E 100%);
        color: #ffffff !important;
        border-radius: 50%;
        text-decoration: none;
        box-shadow: 0 8px 24px rgba(37, 211, 102, 0.45);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .whatsapp-float-btn:hover {
        transform: scale(1.08) translateY(-3px);
        box-shadow: 0 12px 30px rgba(37, 211, 102, 0.6);
        color: #ffffff !important;
    }

    .whatsapp-icon-box {
        font-size: 32px;
        line-height: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        z-index: 2;
    }

    .whatsapp-pulse-ring {
        position: absolute;
        inset: -6px;
        border-radius: 50%;
        background: rgba(37, 211, 102, 0.4);
        animation: waPulse 2s infinite ease-out;
        z-index: 1;
    }

    @keyframes waPulse {
        0% {
            transform: scale(0.95);
            opacity: 0.8;
        }
        50% {
            transform: scale(1.25);
            opacity: 0;
        }
        100% {
            transform: scale(1.25);
            opacity: 0;
        }
    }

    .whatsapp-tooltip {
        position: absolute;
        right: 72px;
        background: #0f172a;
        color: #ffffff;
        padding: 7px 14px;
        border-radius: 20px;
        font-size: 12.5px;
        font-weight: 700;
        white-space: nowrap;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.18);
        opacity: 0;
        visibility: hidden;
        transform: translateX(10px);
        transition: all 0.25s ease;
        border: 1px solid rgba(255, 255, 255, 0.1);
        pointer-events: none;
    }

    .whatsapp-tooltip::after {
        content: '';
        position: absolute;
        right: -6px;
        top: 50%;
        transform: translateY(-50%);
        border-width: 6px 0 6px 6px;
        border-style: solid;
        border-color: transparent transparent transparent #0f172a;
    }

    .whatsapp-float-btn:hover .whatsapp-tooltip {
        opacity: 1;
        visibility: visible;
        transform: translateX(0);
    }

    @media (max-width: 576px) {
        .whatsapp-float-container {
            bottom: 20px;
            right: 20px;
        }
        .whatsapp-float-btn {
            width: 54px;
            height: 54px;
        }
        .whatsapp-icon-box {
            font-size: 28px;
        }
    }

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