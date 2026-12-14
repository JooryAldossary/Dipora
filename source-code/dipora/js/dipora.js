// ============================================================
// Shared JavaScript — Dipora
// Task 13: Form Validation         — Author: Kholod Alawi Alattas
// Task 14: Help Window             — Author: Ruaa Yasser Alghamdi
// Task 15: Accessibility shortcuts — Author: Kholod Alawi Alattas
// Task 16: Reusable utility funcs  — Author: Kholod Alawi Alattas
// ============================================================

// ── Task 15: Keyboard shortcut for admin access ───────────
// Ctrl+Shift+A navigates to the admin login page.
// This provides a subtle, non-public route to the admin panel.
document.addEventListener('keydown', function (e) {
  if (e.ctrlKey && e.shiftKey && (e.key === 'A' || e.key === 'a')) {
    window.location.href = 'admin-login.php';
  }
});

// ── Task 13: Form validation with native browser tooltips ──
// For every form that has at least one required field:
//   1. We add "novalidate" in JS so we fully control when validation runs.
//   2. On submit, checkValidity() tests all fields at once.
//   3. If invalid: prevent the submit, add class "submitted" (triggers
//      the red-border CSS rule form.submitted :invalid), then call
//      reportValidity() so the browser shows its native tooltip on the
//      first failing field.
//   4. If all fields are valid the form submits normally.
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('form').forEach(function (form) {
    // Skip forms that have no required fields — they don't need validation
    if (!form.querySelector('[required]')) return;

    // Disable browser auto-validation so our JS controls the flow
    form.setAttribute('novalidate', '');

    form.addEventListener('submit', function (e) {
      if (!form.checkValidity()) {
        e.preventDefault();                    // Stop the form from submitting
        form.classList.add('submitted');       // Activate red-border CSS
        form.reportValidity();                 // Show native browser tooltip
      }
      // If checkValidity() returns true, the submit proceeds normally
    });
  });
});

// ── Reusable confirmation dialog (used by admin "View Site") ──
// Replaces the browser's built-in confirm() with a styled modal.
// message   : string shown in the dialog body
// onConfirm : callback function executed when the user clicks "Yes, leave"
function showConfirm(message, onConfirm) {
  // Create the overlay element once and reuse it on subsequent calls
  var overlay = document.getElementById('dipora-confirm');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.id = 'dipora-confirm';
    // Full-screen semi-transparent backdrop
    overlay.style.cssText = [
      'display:none', 'position:fixed', 'inset:0',
      'background:rgba(0,0,0,0.5)', 'z-index:9999',
      'align-items:center', 'justify-content:center', 'padding:1rem'
    ].join(';');
    overlay.innerHTML =
      '<div style="background:#fffdf5;border-radius:16px;padding:2.5rem 2rem;max-width:380px;width:100%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,0.3);">' +
        '<div style="font-size:48px;margin-bottom:1rem;">🌐</div>' +
        '<p id="dipora-confirm-msg" style="color:#3d2b1f;font-size:15px;line-height:1.6;margin-bottom:1.5rem;font-family:\'DM Sans\',sans-serif;"></p>' +
        '<div style="display:flex;gap:0.75rem;justify-content:center;">' +
          '<button id="dipora-confirm-cancel"' +
            ' style="background:transparent;color:#888;border:1px solid #ddd;border-radius:8px;padding:10px 24px;' +
            'font-size:14px;cursor:pointer;font-family:\'DM Sans\',sans-serif;font-weight:600;">' +
            'Cancel' +
          '</button>' +
          '<button id="dipora-confirm-ok"' +
            ' style="background:#1c3820;color:white;border:none;border-radius:8px;padding:10px 24px;' +
            'font-size:14px;cursor:pointer;font-family:\'DM Sans\',sans-serif;font-weight:700;">' +
            'Yes, leave' +
          '</button>' +
        '</div>' +
      '</div>';
    document.body.appendChild(overlay);
  }

  // Inject the caller's message and display the overlay
  document.getElementById('dipora-confirm-msg').textContent = message;
  overlay.style.display = 'flex';

  // Cancel: simply hide the dialog, no action taken
  document.getElementById('dipora-confirm-cancel').onclick = function () {
    overlay.style.display = 'none';
  };
  // Confirm: hide the dialog then run the caller's callback
  document.getElementById('dipora-confirm-ok').onclick = function () {
    overlay.style.display = 'none';
    onConfirm();
  };
}

// ── Reusable info / error popup ───────────────────────────
// Used for stock-limit warnings on the product details page.
// message : string to display
// type    : 'error' shows ⚠️ icon; anything else shows ✓
function showPopup(message, type) {
  // Create the overlay element once and reuse it on subsequent calls
  var overlay = document.getElementById('dipora-popup');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.id = 'dipora-popup';
    overlay.style.cssText = [
      'display:none', 'position:fixed', 'inset:0',
      'background:rgba(0,0,0,0.5)', 'z-index:9999',
      'align-items:center', 'justify-content:center', 'padding:1rem'
    ].join(';');
    overlay.innerHTML =
      '<div style="background:#fffdf5;border-radius:16px;padding:2.5rem 2rem;max-width:380px;width:100%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,0.3);">' +
        '<div id="dipora-popup-icon" style="font-size:48px;margin-bottom:1rem;"></div>' +
        '<p id="dipora-popup-msg" style="color:#3d2b1f;font-size:15px;line-height:1.6;margin-bottom:1.5rem;font-family:\'DM Sans\',sans-serif;"></p>' +
        '<button onclick="document.getElementById(\'dipora-popup\').style.display=\'none\'"' +
          ' style="background:#1c3820;color:white;border:none;border-radius:8px;padding:10px 32px;' +
          'font-size:14px;cursor:pointer;font-family:\'DM Sans\',sans-serif;font-weight:700;">' +
          'OK' +
        '</button>' +
      '</div>';
    document.body.appendChild(overlay);
  }

  // Set icon and message then show the overlay
  document.getElementById('dipora-popup-icon').textContent = type === 'error' ? '⚠️' : '✓';
  document.getElementById('dipora-popup-msg').textContent = message;
  overlay.style.display = 'flex';
}
