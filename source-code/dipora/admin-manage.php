<?php
// ============================================================
// Task 9 & 10: Admin Product Management
// Author: Abrar Ahmad Alkhalifah
// Description: Protected admin dashboard. Allows adding,
//              editing, and deleting products with image
//              upload. Also shows orders and customers tabs.
//              Requires active admin session to access.
// ============================================================
session_start();
require_once 'db_connect.php';

// ── Auth guard ─────────────────────────────────────────────
// Redirect unauthenticated visitors away from the admin panel
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit;
}

// ── Routing ────────────────────────────────────────────────
// Determine which action was requested and which sidebar tab is active
$action = $_GET['action'] ?? '';
$tab    = $_GET['tab']    ?? 'products';

// Logout: destroy the session and send the admin back to the login page
if ($action === 'logout') {
    session_destroy();
    header('Location: admin-login.php');
    exit;
}

// ── Add product ────────────────────────────────────────────
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and sanitise all product fields from the form
    $name      = trim($_POST['name']          ?? '');
    $desc      = trim($_POST['description']   ?? '');
    $price     = (float)($_POST['price']      ?? 0);
    $stock     = (int)  ($_POST['stock']      ?? 0);
    $type_id   = (int)  ($_POST['type_id']    ?? 0);
    $fruit_id  = (int)  ($_POST['fruit_id']   ?? 0);
    $choc_id   = (int)  ($_POST['chocolate_id'] ?? 0);
    $featured  = isset($_POST['is_featured']) ? 1 : 0; // Checkbox: 1 if ticked, 0 if not
    $img       = ''; // Will be replaced if a valid image is uploaded

    // Handle optional image upload — only accept safe image MIME types
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (in_array($_FILES['product_image']['type'], $allowed)) {
            // Generate a unique filename using the current timestamp
            $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
            $img = 'prod_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['product_image']['tmp_name'], 'images/' . $img);
        }
    }

    // Insert the new product into the database using a prepared statement
    $stmt = $conn->prepare(
        "INSERT INTO products (name, description, price, stock, image_filename, is_featured, type_id, fruit_id, chocolate_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('ssdisiiii', $name, $desc, $price, $stock, $img, $featured, $type_id, $fruit_id, $choc_id);
    $stmt->execute();
    $stmt->close();
    // Redirect with a flash message to confirm success
    header('Location: admin-manage.php?tab=products&msg=added');
    exit;
}

// ── Save edited product ────────────────────────────────────
if ($action === 'save_edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id        = (int)  ($_POST['product_id']   ?? 0);
    $name      = trim($_POST['name']            ?? '');
    $desc      = trim($_POST['description']     ?? '');
    $price     = (float)($_POST['price']        ?? 0);
    $stock     = (int)  ($_POST['stock']        ?? 0);
    $type_id   = (int)  ($_POST['type_id']      ?? 0);
    $fruit_id  = (int)  ($_POST['fruit_id']     ?? 0);
    $choc_id   = (int)  ($_POST['chocolate_id'] ?? 0);
    $featured  = isset($_POST['is_featured']) ? 1 : 0;

    // Keep existing image filename unless the admin uploads a new one
    $res = $conn->query("SELECT image_filename FROM products WHERE product_id = $id");
    $img = $res ? $res->fetch_assoc()['image_filename'] : '';

    // If a new image was uploaded, overwrite the filename
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (in_array($_FILES['product_image']['type'], $allowed)) {
            $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
            $img = 'prod_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['product_image']['tmp_name'], 'images/' . $img);
        }
    }

    // Update all product fields in the database
    $stmt = $conn->prepare(
        "UPDATE products
         SET name=?, description=?, price=?, stock=?, image_filename=?, is_featured=?, type_id=?, fruit_id=?, chocolate_id=?
         WHERE product_id=?"
    );
    $stmt->bind_param('ssdisiiiii', $name, $desc, $price, $stock, $img, $featured, $type_id, $fruit_id, $choc_id, $id);
    $stmt->execute();
    $stmt->close();
    header('Location: admin-manage.php?tab=products&msg=updated');
    exit;
}

// ── Delete product ─────────────────────────────────────────
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['product_id'] ?? 0);
    // Remove related order_items first to avoid a foreign key constraint error
    $conn->query("DELETE FROM order_items WHERE product_id = $id");
    $conn->query("DELETE FROM products     WHERE product_id = $id");
    header('Location: admin-manage.php?tab=products&msg=deleted');
    exit;
}

// ── Fetch lookup lists for dropdowns ───────────────────────
// These populate the Type, Fruit, and Chocolate selects in the add/edit modals
$all_types  = $conn->query("SELECT * FROM types      ORDER BY type_id")->fetch_all(MYSQLI_ASSOC);
$all_fruits = $conn->query("SELECT * FROM fruits     ORDER BY fruit_name")->fetch_all(MYSQLI_ASSOC);
$all_chocs  = $conn->query("SELECT * FROM chocolates ORDER BY chocolate_name")->fetch_all(MYSQLI_ASSOC);

// ── Fetch all products for the table ──────────────────────
// JOINs bring in the human-readable names instead of just foreign key IDs
$products = $conn->query(
    "SELECT p.*, t.type_name, f.fruit_name, c.chocolate_name
     FROM products p
     JOIN types      t ON p.type_id      = t.type_id
     JOIN fruits     f ON p.fruit_id     = f.fruit_id
     JOIN chocolates c ON p.chocolate_id = c.chocolate_id
     ORDER BY p.product_id ASC"
)->fetch_all(MYSQLI_ASSOC);

// ── Stats cards ────────────────────────────────────────────
// Single query calculates all dashboard statistics at once
$stats_row  = $conn->query(
    "SELECT COUNT(*) AS total,
            SUM(type_id = 1) AS fresh,
            SUM(type_id = 2) AS freeze,
            ROUND(AVG(price), 0) AS avg_price
     FROM products"
)->fetch_assoc();
// Separate count for total orders shown in the Orders tab stat card
$total_orders = (int)$conn->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'];

// ── Orders tab ─────────────────────────────────────────────
// Only query orders when that tab is actually open (efficiency)
$orders = [];
if ($tab === 'orders') {
    $orders = $conn->query(
        "SELECT o.*, c.name AS customer_name, c.phone
         FROM orders o
         LEFT JOIN customers c ON o.customer_id = c.customer_id
         ORDER BY o.created_at DESC"
    )->fetch_all(MYSQLI_ASSOC);
}

// ── Customers tab ──────────────────────────────────────────
// Only query customers when that tab is open
$customers = [];
if ($tab === 'customers') {
    // Aggregate order count and total spending per customer
    $customers = $conn->query(
        "SELECT c.*, COUNT(o.order_id) AS order_count, COALESCE(SUM(o.total), 0) AS total_spent
         FROM customers c
         LEFT JOIN orders o ON c.customer_id = o.customer_id
         GROUP BY c.customer_id
         ORDER BY c.created_at DESC"
    )->fetch_all(MYSQLI_ASSOC);
}

// ── Pre-fill edit modal ────────────────────────────────────
// When edit_id is in the URL, fetch that product to populate the edit form
$edit_id      = (int)($_GET['edit_id'] ?? 0);
$edit_product = null;
if ($edit_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
    $stmt->bind_param('i', $edit_id);
    $stmt->execute();
    $edit_product = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ── Pre-fill delete confirm modal ─────────────────────────
// Fetch only the name so the confirmation message can show it
$delete_id      = (int)($_GET['delete_id'] ?? 0);
$delete_product = null;
if ($delete_id > 0) {
    $stmt = $conn->prepare("SELECT product_id, name FROM products WHERE product_id = ?");
    $stmt->bind_param('i', $delete_id);
    $stmt->execute();
    $delete_product = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ── Flash message after add / edit / delete ────────────────
// The msg parameter is set in the redirect URL after each action
$msg = $_GET['msg'] ?? '';
if ($msg === 'added') {
    $flash = ['color' => '#2E7D4F', 'text' => '✓ Product added successfully.'];
} elseif ($msg === 'updated') {
    $flash = ['color' => '#2E7D4F', 'text' => '✓ Product updated successfully.'];
} elseif ($msg === 'deleted') {
    $flash = ['color' => '#c0392b', 'text' => '✓ Product deleted.'];
} else {
    $flash = null;
}

// Map tab names to page titles shown in the top bar
$topbar_titles = [
    'products'  => 'Product Management',
    'orders'    => 'Orders',
    'customers' => 'Customers',
];
$topbar_title = $topbar_titles[$tab] ?? 'Product Management';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dipora — Admin Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <style>
    body { background-color: #f0ece0; display: flex; }

    /* ── Sidebar ── */
    .sidebar {
      width: 220px; background-color: var(--forest);
      min-height: 100vh; display: flex; flex-direction: column;
      flex-shrink: 0; position: fixed; top: 0; left: 0; height: 100%;
    }
    .sidebar-logo {
      font-family: 'Playfair Display', serif; font-size: 22px; font-weight: 700;
      color: var(--cream); padding: 1.75rem 1.5rem 1rem;
      border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    .sidebar-sub {
      font-size: 10px; color: #6A9A72; letter-spacing: 0.08em;
      text-transform: uppercase; padding: 0.75rem 1.5rem;
      border-bottom: 1px solid rgba(255,255,255,0.08);
    }
    .sidebar-nav { padding: 1rem 0; flex: 1; }
    .nav-item {
      display: flex; align-items: center; gap: 0.75rem;
      padding: 0.75rem 1.5rem; font-size: 13px; color: #A8C8A0;
      border-left: 3px solid transparent; text-decoration: none;
    }
    .nav-item:hover,
    .nav-item.active { background-color: rgba(255,255,255,0.06); color: var(--cream); border-left-color: var(--honey); }
    .nav-item .ico { font-size: 16px; width: 20px; text-align: center; }
    .sidebar-foot { padding: 1.5rem; }
    .btn-logout {
      display: block; width: 100%; background-color: var(--berry); color: #fff;
      border: none; border-radius: 8px; padding: 10px; font-size: 13px;
      font-family: 'DM Sans', sans-serif; font-weight: 600; cursor: pointer;
      text-align: center; text-decoration: none;
    }
    .btn-logout:hover { opacity: 0.85; }

    /* ── Main ── */
    .main { margin-left: 220px; flex: 1; min-height: 100vh; }
    .topbar {
      background-color: white; border-bottom: 1px solid var(--border);
      padding: 0 2rem; height: 60px;
      display: flex; align-items: center; justify-content: space-between;
    }
    .topbar-title { font-size: 16px; font-weight: 700; color: var(--forest); }
    .topbar-user {
      font-size: 13px; color: var(--muted); background-color: var(--leaf-lt);
      padding: 6px 14px; border-radius: 20px;
    }
    .content { padding: 2rem; }
    .flash-msg {
      border-radius: 10px; padding: 0.85rem 1.25rem;
      font-size: 13px; font-weight: 600; margin-bottom: 1.5rem;
    }

    /* ── Stats ── */
    .stats-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 1rem; margin-bottom: 2rem; }
    .stat-card {
      background-color: white; border: 1px solid var(--border);
      border-radius: 14px; padding: 1.25rem 1.5rem;
    }
    .stat-lbl { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.07em; color: #888; margin-bottom: 0.5rem; }
    .stat-val { font-family: 'Playfair Display', serif; font-size: 28px; font-weight: 700; color: var(--forest); }
    .stat-sub { font-size: 11px; color: var(--muted); margin-top: 2px; }

    /* ── Toolbar ── */
    .toolbar { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem; }
    .toolbar input {
      flex: 1; background-color: white; border: 1px solid var(--border);
      border-radius: 10px; padding: 10px 16px; font-size: 14px;
      font-family: 'DM Sans', sans-serif; color: var(--cacao); outline: none;
    }
    .toolbar input:focus { border-color: var(--leaf); }
    .btn-add {
      background-color: var(--forest); color: var(--cream);
      border: none; border-radius: 10px; padding: 10px 20px;
      font-size: 13px; font-family: 'DM Sans', sans-serif; font-weight: 700;
      cursor: pointer; white-space: nowrap;
    }
    .btn-add:hover { background-color: var(--leaf); }

    /* ── Table ── */
    .table-card {
      background-color: white; border: 1px solid var(--border);
      border-radius: 14px; overflow: hidden;
    }
    .table-hdr { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border); }
    .table-hdr h3 { font-size: 14px; font-weight: 700; color: var(--forest); }
    table { width: 100%; border-collapse: collapse; }
    thead tr { background-color: #f8f6f0; }
    th {
      text-align: left; font-size: 11px; font-weight: 700;
      text-transform: uppercase; letter-spacing: 0.06em; color: #888;
      padding: 0.75rem 1rem; border-bottom: 1px solid var(--border);
    }
    td {
      padding: 0.9rem 1rem; font-size: 13px; color: var(--cacao);
      border-bottom: 1px solid #f0ece0; vertical-align: middle;
    }
    tbody tr:last-child td { border-bottom: none; }
    tbody tr:hover { background-color: #faf8f2; }
    .prod-thumb { width: 46px; height: 46px; border-radius: 10px; overflow: hidden; }
    .prod-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .type-badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
    .badge-fresh  { background-color: var(--leaf-lt);  color: var(--leaf); }
    .badge-freeze { background-color: #e8e0ff; color: #5030a0; }
    .status-badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
    .status-pending   { background-color: #fff3cd; color: #856404; }
    .status-confirmed { background-color: var(--leaf-lt); color: var(--leaf); }
    .status-delivered { background-color: #d4edda; color: #155724; }
    .status-cancelled { background-color: var(--berry-lt); color: var(--berry); }
    .tbl-edit {
      background-color: var(--honey-lt); color: var(--cacao);
      border: 1px solid #d4b84a; border-radius: 6px; padding: 4px 12px;
      font-size: 12px; font-family: 'DM Sans', sans-serif; font-weight: 600;
      cursor: pointer; margin-right: 4px; text-decoration: none; display: inline-block;
    }
    .tbl-edit:hover { background-color: var(--honey); }
    .tbl-del {
      background-color: var(--berry-lt); color: var(--berry);
      border: 1px solid #f0b8c4; border-radius: 6px; padding: 4px 12px;
      font-size: 12px; font-family: 'DM Sans', sans-serif; font-weight: 600;
      cursor: pointer; text-decoration: none; display: inline-block;
    }
    .tbl-del:hover { background-color: var(--berry); color: white; }

    /* ── Modals ── */
    .modal-overlay {
      display: none; position: fixed; top: 0; left: 0;
      width: 100%; height: 100%; background-color: rgba(28,56,32,0.6);
      z-index: 200; align-items: center; justify-content: center; padding: 2rem;
    }
    .modal-overlay.show { display: flex; }
    .modal {
      background-color: var(--cream); border-radius: 18px; padding: 2.5rem;
      width: 100%; max-width: 540px; max-height: 90vh; overflow-y: auto;
    }
    .modal h2 {
      font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 700;
      color: var(--forest); margin-bottom: 1.5rem;
    }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .upload-area {
      border: 2px dashed var(--border); border-radius: 10px; padding: 1.5rem;
      text-align: center; cursor: pointer; margin-bottom: 1rem; position: relative;
    }
    .upload-area:hover { border-color: var(--leaf); }
    .upload-area p { font-size: 13px; color: var(--muted); margin-top: 0.5rem; }
    .upload-area input[type="file"] {
      position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
    }
    .modal-footer { display: flex; gap: 0.75rem; margin-top: 1.5rem; }
    .btn-save {
      background-color: var(--forest); color: var(--cream); border: none;
      border-radius: 10px; padding: 12px 28px; font-size: 14px;
      font-family: 'DM Sans', sans-serif; font-weight: 700; cursor: pointer; flex: 1;
    }
    .btn-save:hover { background-color: var(--leaf); }
    .btn-cancel {
      background-color: transparent; color: var(--muted); border: 1px solid var(--border);
      border-radius: 10px; padding: 12px 28px; font-size: 14px;
      font-family: 'DM Sans', sans-serif; font-weight: 600; cursor: pointer;
    }
    .btn-delete-confirm {
      background-color: var(--berry); color: white; border: none;
      border-radius: 10px; padding: 12px 28px; font-size: 14px;
      font-family: 'DM Sans', sans-serif; font-weight: 700; cursor: pointer;
    }
    .empty-table { text-align: center; padding: 3rem; color: var(--muted); font-size: 14px; }

    @media (max-width: 900px) { .stats-grid { grid-template-columns: repeat(2,1fr); } }
  </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-logo">Dipora</div>
  <div class="sidebar-sub">Admin Panel</div>
  <nav class="sidebar-nav">
    <a href="?tab=products"  class="nav-item <?= $tab === 'products'  ? 'active' : '' ?>"><span class="ico">📦</span> Products</a>
    <a href="?tab=orders"    class="nav-item <?= $tab === 'orders'    ? 'active' : '' ?>"><span class="ico">📋</span> Orders</a>
    <a href="?tab=customers" class="nav-item <?= $tab === 'customers' ? 'active' : '' ?>"><span class="ico">👥</span> Customers</a>
    <a href="#" class="nav-item"
       onclick="showConfirm('Leave the admin panel and go to the main site?', function(){ window.location.href='index.php'; }); return false;">
      <span class="ico">🌐</span> View Site
    </a>
  </nav>
  <div class="sidebar-foot">
    <a href="?action=logout" class="btn-logout">Sign Out</a>
  </div>
</aside>

<!-- MAIN -->
<div class="main">

  <div class="topbar">
    <div class="topbar-title"><?= htmlspecialchars($topbar_title) ?></div>
    <div class="topbar-user">👤 <?= htmlspecialchars($_SESSION['admin_user'] ?? 'admin') ?></div>
  </div>

  <div class="content">

    <?php if ($flash): ?>
      <div class="flash-msg" style="background-color: <?= $flash['color'] ?>22; color: <?= $flash['color'] ?>; border: 1px solid <?= $flash['color'] ?>44;">
        <?= $flash['text'] ?>
      </div>
    <?php endif; ?>

    <!-- ════════════════════════════════════════ PRODUCTS TAB ══ -->
    <?php if ($tab === 'products'): ?>

      <!-- Stats -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-lbl">Total Products</div>
          <div class="stat-val"><?= (int)($stats_row['total'] ?? 0) ?></div>
          <div class="stat-sub">In inventory</div>
        </div>
        <div class="stat-card">
          <div class="stat-lbl">Fresh Dipped</div>
          <div class="stat-val"><?= (int)($stats_row['fresh'] ?? 0) ?></div>
          <div class="stat-sub">Type 1</div>
        </div>
        <div class="stat-card">
          <div class="stat-lbl">Freeze-Dried</div>
          <div class="stat-val"><?= (int)($stats_row['freeze'] ?? 0) ?></div>
          <div class="stat-sub">Type 2</div>
        </div>
        <div class="stat-card">
          <div class="stat-lbl">Avg. Price</div>
          <div class="stat-val">SAR <?= (int)($stats_row['avg_price'] ?? 0) ?></div>
          <div class="stat-sub">Per product</div>
        </div>
      </div>

      <!-- Toolbar -->
      <div class="toolbar">
        <input type="text" id="search-input" placeholder="🔍  Search by name, type, fruit, chocolate…">
        <button class="btn-add" onclick="document.getElementById('addModal').classList.add('show')">+ Add Product</button>
      </div>

      <!-- Products table -->
      <div class="table-card">
        <div class="table-hdr"><h3>All Products</h3></div>
        <table>
          <thead>
            <tr>
              <th>Image</th>
              <th>Name</th>
              <th>Type</th>
              <th>Fruit</th>
              <th>Chocolate</th>
              <th>Price</th>
              <th>Stock</th>
              <th>Featured</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($products)): ?>
              <tr><td colspan="9" class="empty-table">No products found.</td></tr>
            <?php else: ?>
              <?php foreach ($products as $p): ?>
                <tr>
                  <td>
                    <div class="prod-thumb">
                      <?php if ($p['image_filename']): ?>
                        <img src="images/<?= htmlspecialchars($p['image_filename']) ?>"
                             alt="<?= htmlspecialchars($p['name']) ?>">
                      <?php else: ?>
                        <div style="width:100%;height:100%;background:#eee;display:flex;align-items:center;justify-content:center;font-size:20px;">🍫</div>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td>
                    <strong><?= htmlspecialchars($p['name']) ?></strong><br>
                    <span style="font-size:11px;color:#aaa;"><?= htmlspecialchars($p['image_filename'] ?: '—') ?></span>
                  </td>
                  <td>
                    <span class="type-badge <?= $p['type_id'] == 1 ? 'badge-fresh' : 'badge-freeze' ?>">
                      <?= htmlspecialchars($p['type_name']) ?>
                    </span>
                  </td>
                  <td><?= htmlspecialchars($p['fruit_name']) ?></td>
                  <td><?= htmlspecialchars($p['chocolate_name']) ?></td>
                  <td><strong>SAR <?= number_format($p['price'], 0) ?></strong></td>
                  <td><?= (int)$p['stock'] ?></td>
                  <td><?= $p['is_featured'] ? '⭐' : '—' ?></td>
                  <td>
                    <a class="tbl-edit" href="?tab=products&edit_id=<?= $p['product_id'] ?>">Edit</a>
                    <a class="tbl-del"  href="?tab=products&delete_id=<?= $p['product_id'] ?>">Delete</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    <!-- ════════════════════════════════════════ ORDERS TAB ═══ -->
    <?php elseif ($tab === 'orders'): ?>

      <div class="stats-grid" style="grid-template-columns:repeat(2,1fr);max-width:500px;">
        <div class="stat-card">
          <div class="stat-lbl">Total Orders</div>
          <div class="stat-val"><?= $total_orders ?></div>
          <div class="stat-sub">All time</div>
        </div>
        <div class="stat-card">
          <div class="stat-lbl">Total Products</div>
          <div class="stat-val"><?= (int)($stats_row['total'] ?? 0) ?></div>
          <div class="stat-sub">In inventory</div>
        </div>
      </div>

      <div class="table-card">
        <div class="table-hdr"><h3>All Orders</h3></div>
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Customer</th>
              <th>Phone</th>
              <th>Subtotal</th>
              <th>VAT</th>
              <th>Delivery</th>
              <th>Total</th>
              <th>Status</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($orders)): ?>
              <tr><td colspan="9" class="empty-table">No orders yet.</td></tr>
            <?php else: ?>
              <?php foreach ($orders as $o): ?>
                <tr>
                  <td><strong>#<?= $o['order_id'] ?></strong></td>
                  <td><?= htmlspecialchars($o['customer_name'] ?? '—') ?></td>
                  <td><?= htmlspecialchars($o['phone'] ?? '—') ?></td>
                  <td>SAR <?= number_format($o['subtotal'], 2) ?></td>
                  <td>SAR <?= number_format($o['vat'], 2) ?></td>
                  <td>SAR <?= number_format($o['delivery_fee'], 2) ?></td>
                  <td><strong>SAR <?= number_format($o['total'], 2) ?></strong></td>
                  <td>
                    <span class="status-badge status-<?= htmlspecialchars($o['status']) ?>">
                      <?= ucfirst(htmlspecialchars($o['status'])) ?>
                    </span>
                  </td>
                  <td style="font-size:12px;color:var(--muted);">
                    <?= date('d M Y, H:i', strtotime($o['created_at'])) ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    <!-- ════════════════════════════════════════ CUSTOMERS TAB ═ -->
    <?php elseif ($tab === 'customers'): ?>

      <div class="table-card">
        <div class="table-hdr"><h3>All Customers</h3></div>
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Name</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Address</th>
              <th>Orders</th>
              <th>Total Spent</th>
              <th>Joined</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($customers)): ?>
              <tr><td colspan="8" class="empty-table">No customers yet.</td></tr>
            <?php else: ?>
              <?php foreach ($customers as $c): ?>
                <tr>
                  <td><?= $c['customer_id'] ?></td>
                  <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
                  <td><?= htmlspecialchars($c['email'] ?: '—') ?></td>
                  <td><?= htmlspecialchars($c['phone'] ?: '—') ?></td>
                  <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    <?= htmlspecialchars($c['address'] ?: '—') ?>
                  </td>
                  <td><?= (int)$c['order_count'] ?></td>
                  <td>SAR <?= number_format($c['total_spent'], 2) ?></td>
                  <td style="font-size:12px;color:var(--muted);">
                    <?= date('d M Y', strtotime($c['created_at'])) ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    <?php endif; ?>
  </div><!-- /content -->
</div><!-- /main -->


<!-- ═══════════════════════════ ADD PRODUCT MODAL ════════════ -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <h2>Add New Product</h2>
    <form method="POST" action="?action=add&tab=products" enctype="multipart/form-data">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Product Name</label>
          <input class="form-input" name="name" placeholder="e.g. Dark Chocolate Mango" required>
        </div>
        <div class="form-group">
          <label class="form-label">Price (SAR)</label>
          <input class="form-input" name="price" type="number" step="0.01" min="0.01" placeholder="e.g. 65" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Type</label>
          <select class="form-select" name="type_id" required>
            <?php foreach ($all_types as $t): ?>
              <option value="<?= $t['type_id'] ?>"><?= htmlspecialchars($t['type_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Stock</label>
          <input class="form-input" name="stock" type="number" min="0" placeholder="e.g. 25" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Fruit</label>
          <select class="form-select" name="fruit_id" required>
            <?php foreach ($all_fruits as $fr): ?>
              <option value="<?= $fr['fruit_id'] ?>"><?= htmlspecialchars($fr['fruit_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Chocolate</label>
          <select class="form-select" name="chocolate_id" required>
            <?php foreach ($all_chocs as $ch): ?>
              <option value="<?= $ch['chocolate_id'] ?>"><?= htmlspecialchars($ch['chocolate_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea class="form-textarea" name="description" rows="3" placeholder="Short product description…"></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Product Image</label>
        <div class="upload-area">
          <div style="font-size:32px;">📷</div>
          <p>Click to upload image (JPG, PNG, WebP)</p>
          <input type="file" name="product_image" accept="image/*">
        </div>
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:.75rem;">
        <input type="checkbox" name="is_featured" id="featAdd" style="width:16px;height:16px;">
        <label class="form-label" for="featAdd" style="margin:0;cursor:pointer;">Mark as Featured (shown on homepage)</label>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-cancel" onclick="document.getElementById('addModal').classList.remove('show')">Cancel</button>
        <button type="submit" class="btn-save">Save Product</button>
      </div>
    </form>
  </div>
</div>


<!-- ═══════════════════════════ EDIT PRODUCT MODAL ══════════ -->
<div class="modal-overlay" id="editModal" <?= $edit_product ? 'style="display:flex;"' : '' ?>>
  <div class="modal">
    <h2>Edit Product</h2>
    <?php $ep = $edit_product ?? []; ?>
    <form method="POST" action="?action=save_edit&tab=products" enctype="multipart/form-data">
      <input type="hidden" name="product_id" value="<?= (int)($ep['product_id'] ?? 0) ?>">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Product Name</label>
          <input class="form-input" name="name" value="<?= htmlspecialchars($ep['name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Price (SAR)</label>
          <input class="form-input" name="price" type="number" step="0.01" min="0.01"
                 value="<?= htmlspecialchars($ep['price'] ?? '') ?>" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Type</label>
          <select class="form-select" name="type_id" required>
            <?php foreach ($all_types as $t): ?>
              <option value="<?= $t['type_id'] ?>"
                <?= isset($ep['type_id']) && $ep['type_id'] == $t['type_id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($t['type_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Stock</label>
          <input class="form-input" name="stock" type="number" min="0"
                 value="<?= (int)($ep['stock'] ?? 0) ?>" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Fruit</label>
          <select class="form-select" name="fruit_id" required>
            <?php foreach ($all_fruits as $fr): ?>
              <option value="<?= $fr['fruit_id'] ?>"
                <?= isset($ep['fruit_id']) && $ep['fruit_id'] == $fr['fruit_id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($fr['fruit_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Chocolate</label>
          <select class="form-select" name="chocolate_id" required>
            <?php foreach ($all_chocs as $ch): ?>
              <option value="<?= $ch['chocolate_id'] ?>"
                <?= isset($ep['chocolate_id']) && $ep['chocolate_id'] == $ch['chocolate_id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($ch['chocolate_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea class="form-textarea" name="description" rows="3"><?= htmlspecialchars($ep['description'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Product Image</label>
        <div class="upload-area">
          <div style="font-size:32px;">📷</div>
          <p><?= $ep['image_filename'] ? htmlspecialchars($ep['image_filename']) . ' (upload to replace)' : 'Click to upload image' ?></p>
          <input type="file" name="product_image" accept="image/*">
        </div>
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:.75rem;">
        <input type="checkbox" name="is_featured" id="featEdit" style="width:16px;height:16px;"
               <?= !empty($ep['is_featured']) ? 'checked' : '' ?>>
        <label class="form-label" for="featEdit" style="margin:0;cursor:pointer;">Mark as Featured</label>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-cancel"
          onclick="document.getElementById('editModal').classList.remove('show');window.history.replaceState(null,'','?tab=products')">
          Cancel
        </button>
        <button type="submit" class="btn-save">Save Changes</button>
      </div>
    </form>
  </div>
</div>


<!-- ══════════════════════ DELETE CONFIRM MODAL ══════════════ -->
<div class="modal-overlay" id="deleteModal" <?= $delete_product ? 'style="display:flex;"' : '' ?>>
  <div class="modal" style="max-width:420px;text-align:center;">
    <div style="font-size:48px;margin-bottom:1rem;">🗑️</div>
    <h2>Delete Product?</h2>
    <p style="font-size:14px;color:var(--muted);margin-bottom:1.5rem;line-height:1.6;">
      Are you sure you want to delete
      <strong><?= htmlspecialchars($delete_product['name'] ?? 'this product') ?></strong>?
      This action cannot be undone.
    </p>
    <form method="POST" action="?action=delete&tab=products">
      <input type="hidden" name="product_id" value="<?= (int)($delete_product['product_id'] ?? 0) ?>">
      <div style="display:flex;gap:1rem;justify-content:center;">
        <button type="button" class="btn-cancel"
          onclick="document.getElementById('deleteModal').classList.remove('show');window.history.replaceState(null,'','?tab=products')">
          Cancel
        </button>
        <button type="submit" class="btn-delete-confirm">Delete</button>
      </div>
    </form>
  </div>
</div>


<script src="js/dipora.js"></script>
<script>
  var searchInput = document.getElementById('search-input');
  if (searchInput) {
    searchInput.addEventListener('input', function () {
      var q    = this.value.toLowerCase().trim();
      var rows = document.querySelectorAll('tbody tr');
      rows.forEach(function (row) {
        row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  }
</script>

</body>
</html>
