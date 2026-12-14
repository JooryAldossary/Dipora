<?php
// One-time migration: remove (FD) from product names in the live database.
// Run this file once via http://localhost/dipora-website-final/dipora/fix_products.php
// then DELETE this file.
require_once 'db_connect.php';

$updates = [
    [6, 'Milk White Chocolate Strawberry'],
    [8, 'Peanut Butter Milk Chocolate Banana'],
];

$done = [];
foreach ($updates as [$id, $name]) {
    $stmt = $conn->prepare("UPDATE products SET name = ? WHERE product_id = ?");
    $stmt->bind_param('si', $name, $id);
    $stmt->execute();
    $done[] = "Product #$id → $name (rows affected: {$stmt->affected_rows})";
    $stmt->close();
}

echo "<pre>Done:\n" . implode("\n", $done) . "\n\nYou can delete this file now.</pre>";
