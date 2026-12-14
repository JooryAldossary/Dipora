<?php
// ============================================================
// Task 11: Contact Page
// Author: Ameera Jaber Alrashdi
// Description: Displays shop address, working hours, social
//              links, and an embedded Google Maps location.
// ============================================================
session_start();
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
$cart_count = array_sum($_SESSION['cart']);
$active_nav = 'contact';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dipora — Contact Us</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/contact.css">
</head>
<body>

<?php include 'includes/nav.php'; ?>

<main id="main-content">
<div class="page-hero" style="background-color: var(--forest);" aria-label="Page header">
  <h1 style="font-family:'Playfair Display',serif;font-weight:700;color:var(--cream);margin-bottom:.75rem;">Get in Touch</h1>
  <p style="font-size:16px;color:#A8C8A0;line-height:1.7;max-width:520px;margin:0 auto;">
    We'd love to hear from you. Find us in Riyadh or reach out any time.
  </p>
</div>

<div class="contact-grid">

  <!-- Store info -->
  <div>
    <h2 class="info-title">Store Information</h2>

    <div class="info-card">
      <div class="info-item">
        <div class="info-ico ico-green">📍</div>
        <div class="info-text">
          <h4>Address</h4>
          <p>King Fahd Road, Al Olaya District<br>Riyadh, Saudi Arabia 12214</p>
        </div>
      </div>
      <div class="info-item">
        <div class="info-ico ico-berry">📞</div>
        <div class="info-text">
          <h4>Phone</h4>
          <p><a href="tel:+966500000000">+966 50 000 0000</a></p>
        </div>
      </div>
      <div class="info-item">
        <div class="info-ico ico-honey">✉️</div>
        <div class="info-text">
          <h4>Email</h4>
          <p><a href="mailto:hello@dipora.sa">hello@dipora.sa</a></p>
        </div>
      </div>
    </div>

    <div class="hours-card">
      <h3>Working Hours</h3>
      <table class="hours-table">
        <tr>
          <td class="day">Saturday – Thursday</td>
          <td class="time">10:00 AM – 10:00 PM</td>
        </tr>
        <tr class="today-row">
          <td class="day">Friday</td>
          <td class="time">2:00 PM – 11:00 PM</td>
        </tr>
        <tr>
          <td class="day">Public Holidays</td>
          <td class="time">Check social media</td>
        </tr>
      </table>
      <div class="open-badge"><div class="open-dot"></div>Open Now</div>
    </div>

    <div>
      <div class="social-label">Follow Us</div>
      <div class="social-row">
        <a href="#" class="social-btn">📸 Instagram</a>
        <a href="#" class="social-btn">💬 WhatsApp</a>
        <a href="#" class="social-btn">🐦 X / Twitter</a>
      </div>
    </div>
  </div>

  <!-- Map -->
  <div class="map-panel">
    <h2>Our Location</h2>
    <iframe
      class="map-embed"
      src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3624.408!2d46.6753!3d24.6877!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3e2f03890d489399%3A0xba974d1c98e79fd5!2sKing%20Fahd%20Road%2C%20Riyadh%2C%20Saudi%20Arabia!5e0!3m2!1sen!2sus!4v1700000000000!5m2!1sen!2sus"
      allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
    </iframe>
    <br>
    <a href="https://maps.google.com/?q=King+Fahd+Road+Riyadh+Saudi+Arabia" target="_blank" class="map-link">
      📍 Open in Google Maps →
    </a>
  </div>

</div>

</main>
<?php include 'includes/footer.php'; ?>

<script src="js/dipora.js"></script>
</body>
</html>
