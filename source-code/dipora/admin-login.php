<?php
// ============================================================
// Task 8: Admin Authentication
// Author: Abrar Ahmad Alkhalifah
// Description: Admin login page. Validates credentials
//              against the database using password_verify().
//              Sets session on success; shows error on failure.
// ============================================================
session_start();
require_once 'db_connect.php';

// If admin is already logged in, skip the login page entirely
if (isset($_SESSION['admin_id'])) {
    header('Location: admin-manage.php');
    exit;
}

// Holds the error message shown to the user on failed login
$error = '';

// Process the login form when submitted via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Trim whitespace from username; do not trim password (spaces may be intentional)
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Basic presence check before hitting the database
    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        // Use a prepared statement to safely look up the admin by username
        // This prevents SQL injection attacks
        $stmt = $conn->prepare("SELECT admin_id, password FROM admins WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result(); // Buffer result so num_rows is available

        if ($stmt->num_rows === 1) {
            // Bind the result columns to local variables and fetch the row
            $admin_id = 0;
            $hashed   = '';
            $stmt->bind_result($admin_id, $hashed);
            $stmt->fetch();

            // password_verify() safely compares the plain-text input
            // against the bcrypt hash stored in the database
            if (password_verify($password, $hashed ?? '')) {
                // Credentials match — store admin info in the session
                $_SESSION['admin_id']   = $admin_id;
                $_SESSION['admin_user'] = $username;
                header('Location: admin-manage.php');
                exit;
            }
        }
        // Either username not found or password did not match
        $error = 'Invalid username or password.';
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dipora — Admin Login</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/admin-login.css">
</head>
<body>

<nav>
  <div class="nav-inner">
    <a href="index.php" class="nav-logo">Dipora</a>
    <a href="index.php" class="back-link">← Back to site</a>
  </div>
</nav>

<div class="login-wrapper">
  <div class="login-card">

    <div class="login-icon">🔐</div>
    <h1 class="login-title">Admin Login</h1>
    <p class="login-sub">Sign in to manage your Dipora store.</p>

    <?php if ($error): ?>
      <div style="background:#fff0f3;border:1px solid #f0b8c4;border-radius:8px;padding:0.75rem 1rem;margin-bottom:1.25rem;font-size:13px;font-weight:600;color:var(--berry);text-align:center;">
        ⚠️ <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>
    <form method="POST" action="admin-login.php" id="login-form">
      <div class="form-group">
        <label class="form-label" for="username">Username</label>
        <input class="form-input" type="text" id="username" name="username"
               placeholder="Enter your username" required
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input class="form-input" type="password" id="password" name="password"
               placeholder="Enter your password" required>
      </div>

      <button type="submit" class="btn-login">Sign In</button>
    </form>


  </div>
</div>

<script src="js/dipora.js"></script>
</body>
</html>
