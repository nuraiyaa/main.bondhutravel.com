<?php include 'head.php';?>
<?php include 'header.php'; ?>

<style>
:root {
    --primary: #c9a96e;
    --dark: #0c0c0c;
    --card: #151515;
    --text: #ffffff;
    --muted: #a1a1a1;
}

body {
    background: var(--dark);
    color: var(--text);
    font-family: 'Poppins', sans-serif;
}

/* HERO */
.contact-hero {
    position: relative;
    padding: 120px 20px 80px;
    text-align: center;
    background: linear-gradient(to bottom, rgba(0,0,0,0.7), #0c0c0c),
                url('assets/images/contact.webp') center/cover no-repeat;
}

.contact-hero h1 {
    font-size: 48px;
    font-weight: 700;
    letter-spacing: 1px;
}

.breadcrumb {
    color: var(--muted);
    margin-top: 10px;
}

/* MAIN SECTION */
.contact-section {
    padding: 80px 20px;
}

.contact-container {
    max-width: 1200px;
    margin: auto;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
}

/* FORM */
.contact-form {
    background: var(--card);
    padding: 40px;
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.6);
}

.contact-form h2 {
    margin-bottom: 20px;
}

.input-group {
    margin-bottom: 20px;
}

.input-group input,
.input-group textarea {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 8px;
    background: #1e1e1e;
    color: #fff;
    outline: none;
}

.input-group textarea {
    height: 120px;
    resize: none;
}

.btn-submit {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 30px;
    background: var(--primary);
    color: #000;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}

.btn-submit:hover {
    background: #e0c089;
}

/* INFO */
.contact-info {
    padding: 20px;
}

.info-box {
    display: flex;
    gap: 15px;
    margin-bottom: 25px;
    align-items: center;
}

.info-icon {
    width: 50px;
    height: 50px;
    background: var(--card);
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    font-size: 20px;
    color: var(--primary);
}

.info-text h4 {
    margin: 0;
    font-size: 16px;
}

.info-text p {
    margin: 5px 0 0;
    color: var(--muted);
    font-size: 14px;
}

/* MAP */
.map {
    margin-top: 20px;
    border-radius: 12px;
    overflow: hidden;
}

.map iframe {
    width: 100%;
    height: 200px;
    border: 0;
}

/* CTA */
.cta {
    margin: 80px 0;
    padding: 60px 20px;
    text-align: center;
    background: linear-gradient(135deg, #111, #1a1a1a);
    border-radius: 20px;
}

.cta h2 {
    font-size: 32px;
    margin-bottom: 20px;
}

.cta button {
    padding: 12px 30px;
    border-radius: 30px;
    border: none;
    background: var(--primary);
    font-weight: 600;
    cursor: pointer;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .contact-container {
        grid-template-columns: 1fr;
    }

    .contact-hero h1 {
        font-size: 32px;
    }
}
</style>

<!-- HERO -->
<section class="contact-hero">
    <h1>Contact Us</h1>
    <p class="breadcrumb">Home / Contact</p>
</section>

<!-- CONTACT -->
<section class="contact-section">
    <div class="contact-container">

        <!-- FORM -->
        <div class="contact-form">
            <h2>Get In Touch</h2>
            <form action="process-contact.php" method="POST">
                <div class="input-group">
                    <input type="text" name="name" placeholder="Your Name" required>
                </div>
                <div class="input-group">
                    <input type="email" name="email" placeholder="Email Address" required>
                </div>
                <div class="input-group">
                    <input type="text" name="subject" placeholder="Subject">
                </div>
                <div class="input-group">
                    <textarea name="message" placeholder="Your Message"></textarea>
                </div>
                <button class="btn-submit">Send Message</button>
            </form>
        </div>

        <!-- INFO -->
        <div class="contact-info">
            <p style="color: var(--muted); margin-bottom: 30px;">
                Feel free to reach out to us anytime. We are always ready to help you plan your perfect trip.
            </p>

            <div class="info-box">
                <div class="info-icon">📞</div>
                <div class="info-text">
                    <h4>Phone</h4>
                    <p>+8801816-974779</p>
                </div>
            </div>

            <div class="info-box">
                <div class="info-icon">✉️</div>
                <div class="info-text">
                    <h4>Email</h4>
                    <p>support@bondhutravel.com</p>
                </div>
            </div>

            <div class="info-box">
                <div class="info-icon">📍</div>
                <div class="info-text">
                    <h4>Office</h4>
                    <p>আবেদিন মার্কেট, ২য় তলা, দোকান নং -১ শনিরআকরা মোড়, যাত্রাবাড়ী, ঢাকা।</p>
                </div>
            </div>

            <!-- MAP -->
            <div class="map">
               <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3653.2582183158306!2d90.4502479!3d23.702471199999998!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3755b7b18d30a02f%3A0x471f0d09a489ca22!2sYaqeen%20Brand!5e0!3m2!1sen!2sbd!4v1778175611577!5m2!1sen!2sbd" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>

    </div>
</section>

<!-- CTA -->
<section class="cta">
    <h2>We Are Always Ready To Plan Your Perfect Trip</h2>
    <button>Get Started</button>
</section>

<?php include 'footer.php'; ?>