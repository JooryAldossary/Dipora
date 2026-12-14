<?php
// ============================================================
// Shared Component: Footer
// Task 16: Code Efficiency (shared include, no repetition)
// Authors: Wasan Mohammed Alzahrani, Kholod Alawi Alattas
// ============================================================
?>
<footer>
  <div class="footer-inner">
    <div class="footer-grid">
      <div class="footer-brand">
        <div class="brand">Dipora</div>
        <p>Fresh fruit. Pure chocolate.<br>Real indulgence — made in Saudi Arabia.</p>
      </div>
      <div class="footer-col">
        <h4>Shop</h4>
        <a href="products.php">All Products</a>
        <a href="products.php?type=1">Fresh Dipped</a>
        <a href="products.php?type=2">Freeze-Dried</a>
        <a href="checkout.php">Cart</a>
      </div>
      <div class="footer-col">
        <h4>Company</h4>
        <a href="index.php">Home</a>
        <a href="contact.php">Contact Us</a>
      </div>
      <div class="footer-col">
        <h4>Contact</h4>
        <a href="#">📍 Riyadh, KSA</a>
        <a href="#">📞 +966 50 000 0000</a>
        <a href="#">✉ hello@dipora.sa</a>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© 2025 <span class="accent">Dipora</span>. All rights reserved.</span>
      <span style="display:flex;align-items:center;gap:1rem;">
        <span>CIS 423 · Web-based Systems · M2</span>
        <a href="admin-login.php"
           style="display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:600;
                  color:#6A9A72;border:1px solid rgba(106,154,114,0.4);border-radius:20px;
                  padding:4px 12px;text-decoration:none;letter-spacing:0.04em;
                  transition:all 0.2s ease;"
           onmouseover="this.style.backgroundColor='rgba(106,154,114,0.15)';this.style.borderColor='#6A9A72';"
           onmouseout="this.style.backgroundColor='';this.style.borderColor='rgba(106,154,114,0.4)';">
          🔐 Admin Panel
        </a>
      </span>
    </div>
  </div>
</footer>
