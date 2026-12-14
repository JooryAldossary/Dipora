<?php
// ============================================================
// Task 3: Products Page
// Author: Joory Ali Aldossary
// Description: Displays all products retrieved from the
//              database as cards with images. Supports
//              filtering by type, fruit, and chocolate,
//              and a keyword search across product fields.
// ============================================================
session_start();
require_once 'db_connect.php';

// Initialise cart session so it is always a valid array
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Total units in the cart — drives the nav badge counter
$cart_count = array_sum($_SESSION['cart']);

// Fetch all dropdown options for the sidebar filter panels
$all_types      = $conn->query("SELECT * FROM types ORDER BY type_id")->fetch_all(MYSQLI_ASSOC);
$all_fruits     = $conn->query("SELECT * FROM fruits ORDER BY fruit_name")->fetch_all(MYSQLI_ASSOC);
$all_chocolates = $conn->query("SELECT * FROM chocolates ORDER BY chocolate_name")->fetch_all(MYSQLI_ASSOC);

// Read active filter values from the URL query string
$search       = trim($_GET['search'] ?? '');
$type_filter  = (int)($_GET['type'] ?? 0);
$fruit_filter = (int)($_GET['fruit'] ?? 0);
$choc_filter  = (int)($_GET['chocolate'] ?? 0);

// ── Dynamic query building ─────────────────────────────────
// We build the WHERE clause and bind parameters dynamically
// so that any combination of filters can be applied safely
$where  = [];   // Collected WHERE conditions
$params = [];   // Values to bind in order
$types  = '';   // Type string for bind_param (e.g. "sssi")

// Keyword search: match against name, type, fruit, or chocolate
if ($search !== '') {
    $where[]  = "(p.name LIKE ? OR t.type_name LIKE ? OR f.fruit_name LIKE ? OR c.chocolate_name LIKE ?)";
    $like     = '%' . $search . '%';
    // Same $like value bound four times — one per column being searched
    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
    $types   .= 'ssss';
}
if ($type_filter > 0) {
    $where[]  = "p.type_id = ?";
    $params[] = $type_filter;
    $types   .= 'i';
}
if ($fruit_filter > 0) {
    $where[]  = "p.fruit_id = ?";
    $params[] = $fruit_filter;
    $types   .= 'i';
}
if ($choc_filter > 0) {
    $where[]  = "p.chocolate_id = ?";
    $params[] = $choc_filter;
    $types   .= 'i';
}

// Base query — JOINs bring in readable names from related tables
$sql = "SELECT p.*, t.type_name, f.fruit_name, c.chocolate_name
        FROM products p
        JOIN types      t ON p.type_id      = t.type_id
        JOIN fruits     f ON p.fruit_id     = f.fruit_id
        JOIN chocolates c ON p.chocolate_id = c.chocolate_id";

// Append WHERE only if at least one filter is active
if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
// Featured products appear first, then ordered by ID
$sql .= " ORDER BY p.is_featured DESC, p.product_id ASC";

// Use prepared statement when filters are present (prevents SQL injection)
// Fall back to a plain query when there are no parameters to bind
if ($params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params); // Spread operator passes array as individual args
    $stmt->execute();
    $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $products = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

$active_nav = 'products';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dipora — Products</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/products.css">
</head>
<body>

<?php include 'includes/nav.php'; ?>

<div id="main-content" class="page-hero">
  <div class="page-hero-inner">
    <div class="breadcrumb"><a href="index.php">Home</a> / Products</div>
    <h1>Our Products</h1>
    <p>Fresh-dipped and freeze-dried chocolate fruit — crafted daily in Saudi Arabia.</p>
  </div>
</div>

<div class="shop-layout">

  <!-- Sidebar filters -->
  <aside>
    <div class="sidebar-card">
      <h3>Search</h3>
      <form method="GET" action="products.php">
        <div class="search-wrap">
          <span class="search-icon">🔍</span>
          <input type="text" name="search" class="search-input"
                 placeholder="Search products…"
                 value="<?= htmlspecialchars($search) ?>">
        </div>
        <?php if ($type_filter):  ?><input type="hidden" name="type"      value="<?= $type_filter ?>"> <?php endif; ?>
        <?php if ($fruit_filter): ?><input type="hidden" name="fruit"     value="<?= $fruit_filter ?>"> <?php endif; ?>
        <?php if ($choc_filter):  ?><input type="hidden" name="chocolate" value="<?= $choc_filter ?>"> <?php endif; ?>
      </form>
    </div>

    <div class="sidebar-card">
      <h3>Type</h3>
      <a class="filter-btn <?= $type_filter === 0 ? 'active' : '' ?>"
         href="products.php?<?= http_build_query(['search'=>$search,'fruit'=>$fruit_filter,'chocolate'=>$choc_filter]) ?>">All</a>
      <?php foreach ($all_types as $t): ?>
        <a class="filter-btn <?= $type_filter === (int)$t['type_id'] ? 'active' : '' ?>"
           href="products.php?<?= http_build_query(['type'=>$t['type_id'],'search'=>$search,'fruit'=>$fruit_filter,'chocolate'=>$choc_filter]) ?>">
          <?= htmlspecialchars($t['type_name']) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="sidebar-card">
      <h3>Fruit</h3>
      <a class="filter-btn <?= $fruit_filter === 0 ? 'active' : '' ?>"
         href="products.php?<?= http_build_query(['search'=>$search,'type'=>$type_filter,'chocolate'=>$choc_filter]) ?>">All</a>
      <?php foreach ($all_fruits as $fr): ?>
        <a class="filter-btn <?= $fruit_filter === (int)$fr['fruit_id'] ? 'active' : '' ?>"
           href="products.php?<?= http_build_query(['fruit'=>$fr['fruit_id'],'search'=>$search,'type'=>$type_filter,'chocolate'=>$choc_filter]) ?>">
          <?= htmlspecialchars($fr['fruit_name']) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="sidebar-card">
      <h3>Chocolate</h3>
      <a class="filter-btn <?= $choc_filter === 0 ? 'active' : '' ?>"
         href="products.php?<?= http_build_query(['search'=>$search,'type'=>$type_filter,'fruit'=>$fruit_filter]) ?>">All</a>
      <?php foreach ($all_chocolates as $ch): ?>
        <a class="filter-btn <?= $choc_filter === (int)$ch['chocolate_id'] ? 'active' : '' ?>"
           href="products.php?<?= http_build_query(['chocolate'=>$ch['chocolate_id'],'search'=>$search,'type'=>$type_filter,'fruit'=>$fruit_filter]) ?>">
          <?= htmlspecialchars($ch['chocolate_name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </aside>

  <!-- Products grid -->
  <main>
    <div class="products-header">
      <div class="products-count">
        Showing <span><?= count($products) ?></span> product<?= count($products) !== 1 ? 's' : '' ?>
      </div>
      <?php if ($search || $type_filter || $fruit_filter || $choc_filter): ?>
        <a href="products.php" style="font-size:13px;color:var(--berry);font-weight:600;">✕ Clear filters</a>
      <?php endif; ?>
    </div>

    <?php if (empty($products)): ?>
      <p class="no-results">No products match your filters. <a href="products.php" style="color:var(--leaf);font-weight:600;">Clear filters →</a></p>
    <?php else: ?>
      <div class="products-grid">
        <?php foreach ($products as $p): ?>
          <div class="product-card">
            <a href="product-details.php?id=<?= $p['product_id'] ?>">
              <div class="card-img">
                <?php if ($p['is_featured']): ?>
                  <span class="card-badge tag-feat">Featured</span>
                <?php endif; ?>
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
      </div>
    <?php endif; ?>
  </main>
</div>

<?php include 'includes/footer.php'; ?>

<script src="js/dipora.js"></script>
</body>
</html>
