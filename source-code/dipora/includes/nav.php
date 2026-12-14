<?php
// ============================================================
// Shared Component: Navigation Bar
// Task 16: Code Efficiency (shared include, no repetition)
// Task 15: Accessibility (skip link, ARIA roles, aria-current)
// Authors: Wasan Mohammed Alzahrani, Kholod Alawi Alattas
// ============================================================
?>
<a href="#main-content" class="skip-link">Skip to main content</a>
<nav aria-label="Main navigation">
  <div class="nav-inner">
    <a href="index.php" class="nav-logo" aria-label="Dipora — go to homepage">Dipora</a>
    <div class="nav-links" role="menubar">
      <a href="index.php" role="menuitem"<?= ($active_nav ?? '') === 'home'     ? ' class="active" aria-current="page"' : '' ?>>Home</a>
      <a href="products.php" role="menuitem"<?= ($active_nav ?? '') === 'products' ? ' class="active" aria-current="page"' : '' ?>>Products</a>
      <a href="contact.php" role="menuitem"<?= ($active_nav ?? '') === 'contact'  ? ' class="active" aria-current="page"' : '' ?>>Contact</a>
      <a href="checkout.php" role="menuitem" aria-label="Shopping cart<?php if (!empty($cart_count)): ?>, <?= $cart_count ?> item<?= $cart_count !== 1 ? 's' : '' ?><?php endif; ?>"
         class="nav-cart<?= ($active_nav ?? '') === 'cart' ? ' active' : '' ?>">
        🛒 Cart<?php if (!empty($cart_count)): ?> (<?= $cart_count ?>)<?php endif; ?>
      </a>
    </div>
  </div>
</nav>
