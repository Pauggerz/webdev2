<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include 'db.php';

header('Content-Type: application/json');

if (!isset($_GET['date'])) {
    echo json_encode([]);
    exit;
}

$date = $_GET['date'];
$stmt = $conn->prepare("SELECT product_name, SUM(quantity) AS quantity, price, SUM(quantity * price) AS revenue FROM sales_logs WHERE DATE(date_submitted) = ? GROUP BY product_name, price");
$stmt->bind_param("s", $date);
$stmt->execute();
$result = $stmt->get_result();

$sales = [];
while ($row = $result->fetch_assoc()) {
    $sales[] = $row;
}

echo json_encode($sales);