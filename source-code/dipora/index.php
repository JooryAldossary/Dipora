<?php
// ============================================================
// Task 2: Home Page
// Author: Wasan Mohammed Alzahrani
// Description: Main landing page. Displays hero section,
//              featured products from the database, product
//              categories, and past purchases from cookie.
// ============================================================
session_start();
require_once 'db_connect.php';

// Initialise cart session so it is always a valid array
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Total units in the cart — drives the nav badge counter
$cart_count = array_sum($_SESSION['cart']);

// Task 12: Read the past-purchases cookie set at checkout
// The cookie stores product names separated by "|" pipes
$past_purchases = [];
if (isset($_COOKIE['dipora_past_purchases']) && $_COOKIE['dipora_past_purchases'] !== '') {
    $past_purchases = explode('|', $_COOKIE['dipora_past_purchases']);
}

// Fetch up to 4 featured products for the homepage showcase section
// JOINs bring in type, fruit, and chocolate names for display
$featured = $conn->query(
    "SELECT p.*, t.type_name, f.fruit_name, c.chocolate_name
     FROM products p
     JOIN types      t ON p.type_id      = t.type_id
     JOIN fruits     f ON p.fruit_id     = f.fruit_id
     JOIN chocolates c ON p.chocolate_id = c.chocolate_id
     WHERE p.is_featured = 1
     ORDER BY p.product_id ASC
     LIMIT 4"
)->fetch_all(MYSQLI_ASSOC);

$active_nav = 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dipora — Fresh Fruit. Pure Chocolate.</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/index.css">
</head>
<body>

<?php include 'includes/nav.php'; ?>

<main id="main-content">
<!-- HERO -->
<section class="hero" aria-label="Hero banner">
  <div class="hero-content">
    <div class="hero-tag">✦ Fresh · Artisan · Saudi Arabia</div>
    <h1>Fresh fruit.<br><em>Pure chocolate.</em><br>Real indulgence.</h1>
    <p>Premium chocolate-dipped fruits crafted fresh daily.<br>
       Two styles — Fresh Dipped &amp; Freeze-Dried — infinite joy.</p>
    <div class="hero-btns">
      <a href="products.php" class="btn-primary">Shop Now</a>
      <a href="contact.php" class="btn-ghost">Find Us</a>
    </div>
  </div>
</section>

<!-- Task 12: Past Purchases — reads cookie set at checkout (Author: Wasan Mohammed Alzahrani) -->
<?php if (!empty($past_purchases)): ?>
<div style="background-color: var(--honey-lt); border-top: 1px solid #e8c56a; border-bottom: 1px solid #e8c56a; padding: 1.25rem 2rem;">
  <div style="max-width:1100px;margin:0 auto;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
    <span style="font-size:13px;font-weight:700;color:var(--cacao);">Your past purchases:</span>
    <?php foreach ($past_purchases as $item_name): ?>
      <span style="background-color:var(--honey);color:var(--cacao);font-size:12px;font-weight:600;padding:4px 12px;border-radius:20px;">
        <?= htmlspecialchars($item_name) ?>
      </span>
    <?php endforeach; ?>
    <a href="products.php" style="font-size:12px;color:var(--leaf);font-weight:600;margin-left:auto;">Order again →</a>
  </div>
</div>
<?php endif; ?>

<!-- FEATURED PRODUCTS -->
<div class="section">
  <div class="sec-header">
    <div>
      <div class="sec-label">Our bestsellers</div>
      <div class="sec-title">Featured Products</div>
    </div>
    <a href="products.php" class="sec-link">View all →</a>
  </div>

  <div class="products-grid">
    <?php if (empty($featured)): ?>
      <p style="color:var(--muted);grid-column:1/-1;">No featured products found. Make sure the database is seeded.</p>
    <?php else: ?>
      <?php foreach ($featured as $p): ?>
        <div class="product-card">
          <a href="product-details.php?id=<?= $p['product_id'] ?>">
            <div class="card-img">
              <span class="card-badge tag-feat">Featured</span>
              <img src="images/<?= htmlspecialchars($p['image_filename']) ?>"
                   alt="<?= htmlspecialchars($p['name']) ?>">
            </div>
          </a>
          <div class="card-body">
            <div class="card-type"><?= htmlspecialchars($p['type_name']) ?></div>
            <div class="card-name"><?= htmlspecialchars($p['name']) ?></div>
            <div class="card-desc"><?= htmlspecialchars($p['description']) ?></div>
            <div class="card-footer">
              <div class="card-price">SAR <?= number_format($p['price'], 0) ?></div>
              <a href="product-details.php?id=<?= $p['product_id'] ?>" class="card-btn">View Details</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- CATEGORIES -->
<div class="cats-section">
  <div class="cats-inner">
    <div class="sec-label" style="color: #6A9A72;">Explore</div>
    <div class="sec-title" style="color: var(--cream);">Two Styles, Endless Flavour</div>
    <div class="cats-grid">
      <a class="cat-card cat-fresh" href="products.php?type=1">
        <h3>Fresh Dipped</h3>
        <p>Hand-dipped daily. Real fruit coated in premium chocolate and served at peak freshness. Best enjoyed the same day.</p>
        <div class="cat-link">Shop Fresh →</div>
      </a>
      <a class="cat-card cat-freeze" href="products.php?type=2">
        <h3>Freeze-Dried</h3>
        <p>Intense fruit flavour locked in a light, crunchy texture. Longer shelf life, same premium chocolate coating.</p>
        <div class="cat-link">Shop Freeze-Dried →</div>
      </a>
    </div>
  </div>
</div>

<!-- ABOUT -->
<div class="section">
  <div class="about-grid">
    <div class="about-text">
      <div class="label">Our story</div>
      <h2>Made with real fruit. Always.</h2>
      <p>Dipora was born from a simple belief: the best chocolate treats start with real, quality fruit — no artificial flavours, no shortcuts.</p>
      <p>Every piece is made fresh in Saudi Arabia, sourced from the finest seasonal fruits and coated in premium Belgian chocolate.</p>
      <div class="about-stats">
        <div class="stat"><div class="stat-num">2</div><div class="stat-label">Product styles</div></div>
        <div class="stat"><div class="stat-num">100%</div><div class="stat-label">Real fruit</div></div>
        <div class="stat"><div class="stat-num">Fresh</div><div class="stat-label">Made daily</div></div>
        <div class="stat"><div class="stat-num">🇸🇦</div><div class="stat-label">Based in KSA</div></div>
      </div>
    </div>
    <div class="about-visual">
      <div class="av-box" style="background-color: rgba(212,81,106,0.2);">
        <div class="av-dot" style="background-color: #D4516A;"></div>
      </div>
      <div class="av-box" style="background-color: rgba(232,197,106,0.2);">
        <div class="av-dot" style="background-color: #E8C56A;"></div>
      </div>
      <div class="av-box" style="background-color: rgba(46,125,79,0.2);">
        <div class="av-dot" style="background-color: #2E7D4F;"></div>
      </div>
      <div class="av-box" style="background-color: rgba(139,69,19,0.2);">
        <div class="av-dot" style="background-color: #8B4513;"></div>
      </div>
    </div>
  </div>
</div>

</main>
<?php include 'includes/footer.php'; ?>

<script src="js/dipora.js"></script>
</body>
</html>
