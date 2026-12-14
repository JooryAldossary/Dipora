<?php
// Task 6 & 7: Checkout + Buy
// Author: Kholod Alawi Alattas
// Description: Displays cart contents with per-item and
//              grand totals. Allows quantity update, item
//              removal, and emptying the cart. On buy,
//              saves order to database, deducts stock, sets
//              past-purchases cookie, and clears the cart.
session_start();
require_once 'db_connect.php';

// Initialise the cart session array if it does not exist yet
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Flags used to show the success confirmation or an error message
$success      = false;
$order_number = null;
$error        = '';

// Handle all POST actions: update qty, remove item, empty cart, place order
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Update quantity of a specific cart item
    if ($action === 'update') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $qty = (int)($_POST['qty'] ?? 0);
        if ($pid > 0) {
            if ($qty > 0) {
                // Update the quantity in the session cart
                $_SESSION['cart'][$pid] = $qty;
            } else {
                // Quantity is zero, remove the item from the cart
                unset($_SESSION['cart'][$pid]);
            }
        }
        // Redirect to avoid resubmission on browser refresh
        header('Location: checkout.php');
        exit;

    // Remove a single item from the cart
    } elseif ($action === 'remove') {
        $pid = (int)($_POST['product_id'] ?? 0);
        if ($pid > 0) {
            unset($_SESSION['cart'][$pid]);
        }
        header('Location: checkout.php');
        exit;

    // Empty the entire cart
    } elseif ($action === 'empty') {
        $_SESSION['cart'] = [];
        header('Location: checkout.php');
        exit;

    // Place order: validate, save to DB, clear cart
    } elseif ($action === 'place_order') {

        // Collect and sanitise customer details from the form
        $cust_name    = trim($_POST['customer_name']    ?? '');
        $cust_email   = trim($_POST['customer_email']   ?? '');
        $cust_phone   = trim($_POST['customer_phone']   ?? '');
        $cust_address = trim($_POST['customer_address'] ?? '');

        // Server-side validation — all fields and a non-empty cart are required
        if (empty($cust_name)) {
            $error = 'Please enter your full name.';
        } elseif (empty($cust_email)) {
            $error = 'Please enter your email address.';
        } elseif (empty($cust_phone)) {
            $error = 'Please enter your phone number.';
        } elseif (empty($cust_address)) {
            $error = 'Please enter your delivery address.';
        } elseif (empty($_SESSION['cart'])) {
            $error = 'Your cart is empty. Add products before checking out.';
        } else {
            // Build cart items array from the database
            $cart_items = [];
            $subtotal   = 0;

            // Look up each product in the cart to get its current price
            foreach ($_SESSION['cart'] as $pid => $qty) {
                $stmt = $conn->prepare("SELECT product_id, name, price FROM products WHERE product_id = ?");
                $stmt->bind_param('i', $pid);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($row) {
                    $row['qty'] = (int)$qty;
                    $cart_items[] = $row;
                    // Accumulate subtotal: price × quantity for each item
                    $subtotal += $row['price'] * $qty;
                }
            }

            // Calculate delivery fee, 15% VAT, and grand total
            $delivery = $subtotal > 0 ? 15.00 : 0.00;
            $vat      = round($subtotal * 0.15, 2);
            $total    = $subtotal + $delivery + $vat;

            // Insert customer record into the database
            $stmt = $conn->prepare("INSERT INTO customers (name, email, phone, address) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssss', $cust_name, $cust_email, $cust_phone, $cust_address);
            $stmt->execute();
            $customer_id = $conn->insert_id; // ID of the newly created customer row
            $stmt->close();

            // Insert the order linked to that customer
            $stmt = $conn->prepare("INSERT INTO orders (customer_id, subtotal, delivery_fee, vat, total) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('idddd', $customer_id, $subtotal, $delivery, $vat, $total);
            $stmt->execute();
            $order_id = $conn->insert_id; // ID of the newly created order row
            $stmt->close();

            // Insert each cart item and deduct stock
            foreach ($cart_items as $item) {
                $product_id = (int)$item['product_id'];
                $item_qty   = (int)$item['qty'];
                $unit_price = (float)$item['price'];

                // Save a snapshot of the unit price at time of purchase
                $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('iiid', $order_id, $product_id, $item_qty, $unit_price);
                $stmt->execute();
                $stmt->close();

                // Deduct purchased quantity from stock; GREATEST prevents negative stock
                $stmt2 = $conn->prepare("UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE product_id = ?");
                $stmt2->bind_param('ii', $item_qty, $product_id);
                $stmt2->execute();
                $stmt2->close();
            }

            // Build list of purchased product names for the cookie
            $names = [];
            foreach ($cart_items as $item) {
                $names[] = $item['name'];
            }
            // Task 12: Past Purchases, store purchased product names in a 10-day cookie
            setcookie('dipora_past_purchases', implode('|', $names), time() + 60 * 60 * 24 * 10, '/');

            // Clear the session cart and mark the order as successful
            $_SESSION['cart'] = [];
            $success      = true;
            $order_number = $order_id;
        }
    }
}

// Rebuild cart for display on every page load
// We re-fetch from the database so prices and product names
// are always up to date rather than stale session data.
$cart_items = [];
$subtotal   = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $pid => $qty) {
        // Join with types so we can display "Fresh Dipped" / "Freeze-Dried"
        $stmt = $conn->prepare(
            "SELECT p.product_id, p.name, p.price, p.image_filename, t.type_name
             FROM products p
             JOIN types t ON p.type_id = t.type_id
             WHERE p.product_id = ?"
        );
        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) {
            $row['qty'] = (int)$qty;
            $cart_items[] = $row;
            $subtotal += $row['price'] * $qty;
        }
    }
}

// Recalculate totals for the order summary panel
$delivery   = $subtotal > 0 ? 15.00 : 0.00;  // Flat delivery fee, waived on empty cart
$vat        = round($subtotal * 0.15, 2);      // 15% VAT on subtotal only
$total      = $subtotal + $delivery + $vat;
$cart_count = array_sum($_SESSION['cart']);     // Total number of units in cart (for nav badge)
$active_nav = 'cart';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dipora — Cart &amp; Checkout</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/checkout.css">
</head>
<body>

<?php include 'includes/nav.php'; ?>

<main id="main-content" class="container">
  <div class="breadcrumb" aria-label="Breadcrumb"><a href="index.php">Home</a> / Cart</div>

  <?php if ($success): ?>
    <div class="success-box">
      <div class="success-icon">🎉</div>
      <h2>Order Confirmed!</h2>
      <p>Thank you for your order. We'll prepare your chocolate-dipped fruits fresh and have them ready soon.</p>
      <div class="order-ref">Order #<?= $order_number ?></div>
      <a href="products.php" class="btn-primary" style="display:inline-block;text-decoration:none;">
        Continue Shopping →
      </a>
    </div>

  <?php else: ?>
    <h1 class="page-title">Your Cart</h1>

    <div class="checkout-layout">
      <!-- Left: Cart items -->
      <div>
        <div class="cart-head">
          <h2>Items (<?= count($cart_items) ?>)</h2>
          <?php if (!empty($cart_items)): ?>
            <form method="POST" action="checkout.php" style="display:inline;">
              <input type="hidden" name="action" value="empty">
              <button type="submit" class="empty-btn">🗑 Empty Cart</button>
            </form>
          <?php endif; ?>
        </div>

        <?php if (empty($cart_items)): ?>
          <div class="empty-cart-msg">
            <p>Your cart is empty.</p>
            <a href="products.php">Browse Products →</a>
          </div>
        <?php else: ?>
          <?php foreach ($cart_items as $item): ?>
            <div class="cart-item">
              <div class="item-img">
                <img src="images/<?= htmlspecialchars($item['image_filename']) ?>"
                     alt="<?= htmlspecialchars($item['name']) ?>">
              </div>
              <div class="item-info">
                <div class="item-type"><?= htmlspecialchars($item['type_name']) ?></div>
                <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                <div class="item-unit">SAR <?= number_format($item['price'], 2) ?> each</div>
              </div>
              <div class="item-right">
                <form method="POST" action="checkout.php" style="display:inline-flex;align-items:center;">
                  <input type="hidden" name="action" value="update">
                  <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                  <div class="qty-stepper">
                    <button type="submit" name="qty" value="<?= $item['qty'] - 1 ?>" class="qty-btn">−</button>
                    <span class="qty-num"><?= $item['qty'] ?></span>
                    <button type="submit" name="qty" value="<?= $item['qty'] + 1 ?>" class="qty-btn">+</button>
                  </div>
                </form>
                <div class="item-total">SAR <?= number_format($item['price'] * $item['qty'], 2) ?></div>
                <form method="POST" action="checkout.php" style="display:inline;">
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                  <button type="submit" class="item-delete-btn" title="Remove">🗑</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Right: Summary + customer info -->
      <div>
        <div class="summary-card">
          <h2>Order Summary</h2>
          <div class="sum-row"><span>Subtotal</span><span>SAR <?= number_format($subtotal, 2) ?></span></div>
          <div class="sum-row"><span>Delivery</span><span>SAR <?= number_format($delivery, 2) ?></span></div>
          <div class="sum-row"><span>VAT (15%)</span><span>SAR <?= number_format($vat, 2) ?></span></div>
          <div class="sum-row total">
            <span>Total</span>
            <span class="sum-price">SAR <?= number_format($total, 2) ?></span>
          </div>
        </div>

        <div class="customer-card">
          <h2>Your Details</h2>
          <form method="POST" action="checkout.php" id="checkout-form" aria-label="Customer details form">
            <input type="hidden" name="action" value="place_order">
            <div class="form-group">
              <label class="form-label" for="customer_name">Full Name <span style="color:var(--berry)">*</span></label>
              <input class="form-input" type="text" id="customer_name" name="customer_name"
                     placeholder="e.g. Sara Al-Rashid" required aria-required="true" aria-describedby="name-hint"
                     value="<?= htmlspecialchars($_POST['customer_name'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label" for="customer_email">Email <span style="color:var(--berry)">*</span></label>
              <input class="form-input" type="email" id="customer_email" name="customer_email"
                     placeholder="e.g. sara@email.com" required aria-required="true"
                     value="<?= htmlspecialchars($_POST['customer_email'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label" for="customer_phone">Phone <span style="color:var(--berry)">*</span></label>
              <input class="form-input" type="tel" id="customer_phone" name="customer_phone"
                     placeholder="+966 5x xxx xxxx" required aria-required="true"
                     value="<?= htmlspecialchars($_POST['customer_phone'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label" for="customer_address">Delivery Address <span style="color:var(--berry)">*</span></label>
              <textarea class="form-textarea" id="customer_address" name="customer_address"
                        rows="2" placeholder="Street, district, city…" required aria-required="true"><?= htmlspecialchars($_POST['customer_address'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn-buy-now">Place Order →</button>
          </form>
          <a href="products.php" class="btn-continue-shop">← Continue Shopping</a>
        </div>
      </div>
    </div>

  <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>

<script src="js/dipora.js"></script>
</body>
</html>
