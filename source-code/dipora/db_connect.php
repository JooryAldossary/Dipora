<?php
// Database configuration for XAMPP
$host = 'localhost';
$db   = 'dipora_db';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die('<p style="color:red;font-family:sans-serif;padding:2rem;">
         <strong>Database connection failed:</strong> ' . $conn->connect_error . '<br>
         Make sure XAMPP is running and you have imported <code>dipora_db.sql</code> in phpMyAdmin.
         </p>');
}

$conn->set_charset('utf8mb4');

// Seed the default admin account on first run (only if admins table is empty)
$check = $conn->query("SELECT COUNT(*) AS cnt FROM admins");
if ($check) {
    $row = $check->fetch_assoc();
    if ((int)$row['cnt'] === 0) {
        $hash       = password_hash('admin123', PASSWORD_DEFAULT);
        $admin_user = 'admin';
        $stmt = $conn->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
        $stmt->bind_param('ss', $admin_user, $hash);
        $stmt->execute();
        $stmt->close();
    }
}
