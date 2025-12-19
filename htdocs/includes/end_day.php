<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

$username = $_SESSION['username'] ?? 'system';

$sql = "SELECT * FROM sales WHERE quantity > 0";
$result = $conn->query($sql);

$total_qty = 0;
$total_revenue = 0;
$date_now = date('Y-m-d');

while ($row = $result->fetch_assoc()) {
    $product_name = $row['product_name'];
    $quantity = $row['quantity'];
    $price = $row['price'];
    $revenue = $quantity * $price;
    $category = $row['category'];

    $total_qty += $quantity;
    $total_revenue += $revenue;

    $insert = $conn->prepare("INSERT INTO sales_logs (product_name, quantity, price, revenue, category, submitted_by, date_submitted) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $insert->bind_param("sidssss", $product_name, $quantity, $price, $revenue, $category, $username, $date_now);
    $insert->execute();
}

// ✅ Now insert summary into the NEW summary table
$insertSummary = $conn->prepare("INSERT INTO daily_sales_summary (date_submitted, total_qty, total_revenue, submitted_by) VALUES (?, ?, ?, ?)");
$insertSummary->bind_param("sids", $date_now, $total_qty, $total_revenue, $username);
$insertSummary->execute();

// Reset quantities
$conn->query("UPDATE sales SET quantity = 0");

echo json_encode(['success' => true]);
?>