<?php
// ============================================================
// Task 4 & 5: Product Details + Add to Cart
// Author: Ruaa Yasser Alghamdi
// Description: Shows full details of a single product from
//              the database. Allows quantity selection and
//              validates it against available stock (both
//              client-side via JS and server-side in PHP).
//              Adds item to session cart or redirects to
//              checkout on "Buy Now". Includes help modal.
// ============================================================
session_start();
require_once 'db_connect.php';

// Initialise the cart session array if it does not exist yet
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle the Add to Cart / Buy Now form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid    = (int)($_POST['product_id'] ?? 0); // Cast to int to prevent SQL injection
    $qty    = max(1, (int)($_POST['qty'] ?? 1)); // Quantity must be at least 1
    $action = $_POST['action'] ?? '';

    if ($pid > 0) {
        // Server-side stock validation — prevents bypassing the JS limit
        // by fetching the real stock from the database before adding to cart
        $stock_stmt = $conn->prepare("SELECT stock FROM products WHERE product_id = ?");
        $stock_stmt->bind_param('i', $pid);
        $stock_stmt->execute();
        $stock_row = $stock_stmt->get_result()->fetch_assoc();
        $stock_stmt->close();

        $available = $stock_row ? (int)$stock_row['stock'] : 0;
        // How many of this product are already in the session cart
        $current   = isset($_SESSION['cart'][$pid]) ? (int)$_SESSION['cart'][$pid] : 0;

        // Cap quantity so the cart total never exceeds what is physically in stock
        $qty = min($qty, max(0, $available - $current));

        if ($qty > 0) {
            // Add the capped quantity on top of whatever is already in the cart
            $_SESSION['cart'][$pid] = $current + $qty;
        }
    }

    if ($action === 'buy_now') {
        // Skip the confirmation step and go straight to checkout
        header('Location: checkout.php');
        exit;
    } else {
        // Redirect back to the same product page with a flag to show the toast
        header('Location: product-details.php?id=' . $pid . '&added=1');
        exit;
    }
}

// Read the product ID from the URL; default to 1 to avoid invalid queries
$id    = max(1, (int)($_GET['id'] ?? 1));
// Flag used to show the "Added to cart!" toast notification
$added = isset($_GET['added']);

// Fetch the product with its type, fruit, and chocolate names via JOINs
// This avoids multiple separate queries for each related table
$stmt = $conn->prepare(
    "SELECT p.*, t.type_name, f.fruit_name, c.chocolate_name
     FROM products p
     JOIN types      t ON p.type_id      = t.type_id
     JOIN fruits     f ON p.fruit_id     = f.fruit_id
     JOIN chocolates c ON p.chocolate_id = c.chocolate_id
     WHERE p.product_id = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

// If the product ID does not exist, redirect to the products listing
if (!$product) {
    header('Location: products.php');
    exit;
}

// Determine product type to control badge label and help notes content
$is_freeze = $product['type_name'] === 'Freeze-Dried';
$badge     = $is_freeze ? 'Freeze-Dried' : 'Featured';

// Build the help modal bullet points based on product type (Task 14)
// Freeze-dried products have different storage/shelf-life advice than fresh ones
if ($is_freeze) {
    $help_notes = [
        'Shelf life: up to 6 months unopened',
        'Store in a cool, dry place',
        'Contains: ' . $product['chocolate_name'] . ' chocolate, Freeze-dried ' . $product['fruit_name'],
        'Made in a facility that handles nuts and dairy',
        'Delivery available in Riyadh; pickup available in-store',
    ];
} else {
    $help_notes = [
        'Made fresh daily — best consumed within 24 hours',
        'Keep refrigerated to maintain freshness',
        'Contains: ' . $product['chocolate_name'] . ' chocolate, ' . $product['fruit_name'],
        'Made in a facility that handles nuts and dairy',
        'Delivery available in Riyadh; pickup available in-store',
    ];
}

// Cart count drives the number shown in the navigation cart badge
$cart_count = array_sum($_SESSION['cart']);
$active_nav = 'products';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dipora — <?= htmlspecialchars($product['name']) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/product-details.css">
</head>
<body>

<?php include 'includes/nav.php'; ?>

<main id="main-content">
<div style="max-width:1100px;margin:0 auto;padding:1.5rem 2rem 0;">
  <div class="breadcrumb" aria-label="Breadcrumb">
    <a href="index.php">Home</a> /
    <a href="products.php">Products</a> /
    <span><?= htmlspecialchars($product['name']) ?></span>
  </div>
</div>

<div class="product-layout">
  <div>
    <div class="main-image">
      <div class="main-image-badge"><?= htmlspecialchars($badge) ?></div>
      <img src="images/<?= htmlspecialchars($product['image_filename']) ?>"
           alt="<?= htmlspecialchars($product['name']) ?>">
    </div>
  </div>

  <div>
    <div class="product-type-tag"><?= htmlspecialchars($product['type_name']) ?></div>
    <h1 class="product-name"><?= htmlspecialchars($product['name']) ?></h1>
    <div class="product-price">SAR <?= number_format($product['price'], 2) ?></div>
    <p class="product-desc"><?= htmlspecialchars($product['description']) ?></p>

    <div class="meta-row">
      <span class="meta-tag">🍫 <?= htmlspecialchars($product['chocolate_name']) ?> Chocolate</span>
      <span class="meta-tag">🍓 <?= htmlspecialchars($product['fruit_name']) ?><?= $is_freeze ? ' (Freeze-Dried)' : '' ?></span>
      <span class="meta-tag">In Stock: <?= (int)$product['stock'] ?> units</span>
    </div>

    <?php if ($product['stock'] > 0): ?>
      <div class="stock-info">
        <div class="stock-dot"></div>
        <span>In Stock — <strong><?= (int)$product['stock'] ?> units available</strong></span>
      </div>
    <?php else: ?>
      <div class="stock-info stock-out">
        <div class="stock-dot"></div>
        <span><strong>Out of Stock</strong></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="product-details.php" id="cart-form" onsubmit="return validateCartForm()">
      <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
      <input type="hidden" name="qty" id="qty-input" value="1">

      <div class="qty-section">
        <div class="qty-label">Quantity</div>
        <div class="qty-control">
          <button type="button" class="qty-btn" id="qty-minus">−</button>
          <div class="qty-display" id="qty-display">1</div>
          <button type="button" class="qty-btn" id="qty-plus">+</button>
        </div>
        <div id="item-total" style="margin-top:0.6rem;font-size:14px;color:var(--muted);">
          Total: <strong style="color:var(--berry);">SAR <?= number_format($product['price'], 2) ?></strong>
        </div>
      </div>

      <div class="action-btns">
        <button type="submit" name="action" value="add_to_cart" class="btn-secondary"
          <?= $product['stock'] < 1 ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '' ?>>
          Add to Cart
        </button>
        <button type="submit" name="action" value="buy_now" class="btn-primary"
          <?= $product['stock'] < 1 ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '' ?>>
          Buy Now →
        </button>
      </div>
    </form>

    <button type="button" class="help-btn" onclick="openHelpModal()">ℹ️ Help &amp; Product Info</button>
  </div>
</div>

<div class="cart-toast <?= $added ? 'show' : '' ?>" id="cart-toast">✓ Added to cart!</div>

</main>

<!-- Help Modal -->
<div id="help-modal" role="dialog" aria-modal="true" aria-labelledby="help-modal-title"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;padding:1rem;">
  <div style="background:#fffdf5;border-radius:18px;padding:2.5rem;max-width:460px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,0.3);position:relative;">
    <button onclick="closeHelpModal()" aria-label="Close help"
            style="position:absolute;top:1rem;right:1rem;background:none;border:none;font-size:20px;cursor:pointer;color:#aaa;line-height:1;">✕</button>
    <div style="font-size:36px;margin-bottom:0.75rem;">ℹ️</div>
    <h3 id="help-modal-title" style="font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:#1c3820;margin-bottom:1.25rem;">Product Information</h3>
    <ul style="font-size:14px;color:#7a6652;line-height:2;padding-left:1.25rem;">
      <?php foreach ($help_notes as $note): ?>
        <li><?= htmlspecialchars($note) ?></li>
      <?php endforeach; ?>
    </ul>
    <button onclick="closeHelpModal()"
            style="margin-top:1.5rem;width:100%;background:#1c3820;color:white;border:none;border-radius:10px;padding:12px;font-size:14px;font-family:'DM Sans',sans-serif;font-weight:700;cursor:pointer;">
      Got it
    </button>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

<script src="js/dipora.js"></script>
<script>
  var qty          = 1;
  var productStock = <?= (int)$product['stock'] ?>;
  var unitPrice    = <?= (float)$product['price'] ?>;

  function updateQtyDisplay() {
    document.getElementById('qty-display').textContent = qty;
    document.getElementById('qty-input').value = qty;
    var total = (unitPrice * qty).toFixed(2);
    document.getElementById('item-total').innerHTML =
      'Total: <strong style="color:var(--berry);">SAR ' + total + '</strong>';
  }

  document.getElementById('qty-minus').addEventListener('click', function () {
    if (qty > 1) {
      qty--;
      updateQtyDisplay();
    }
  });

  document.getElementById('qty-plus').addEventListener('click', function () {
    if (qty < productStock) {
      qty++;
      updateQtyDisplay();
    } else {
      showPopup('Only ' + productStock + ' unit' + (productStock !== 1 ? 's' : '') + ' available in stock.', 'error');
    }
  });

  function validateCartForm() {
    var q = parseInt(document.getElementById('qty-input').value);
    if (isNaN(q) || q < 1) {
      showPopup('Please select a valid quantity (at least 1).', 'error');
      return false;
    }
    return true;
  }

  function openHelpModal() {
    document.getElementById('help-modal').style.display = 'flex';
  }
  function closeHelpModal() {
    document.getElementById('help-modal').style.display = 'none';
  }
  document.getElementById('help-modal').addEventListener('click', function (e) {
    if (e.target === this) closeHelpModal();
  });

  <?php if ($added): ?>
  setTimeout(function () {
    document.getElementById('cart-toast').classList.remove('show');
  }, 2500);
  <?php endif; ?>
</script>
</body>
</html>
