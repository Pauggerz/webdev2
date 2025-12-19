<?php
header('Content-Type: application/json');
include 'db.php';

$item = trim($_POST['item_name'] ?? '');
$uom = trim($_POST['uom'] ?? null);
$price = $_POST['unit_price'] ?? null;
$begin = $_POST['beginning_inventory'] ?? 0;

// Basic validation
if ($item === '') {
    echo json_encode(['success' => false, 'error' => 'Item name is required.']);
    exit;
}

// Prepare insert query
$stmt = $conn->prepare("INSERT INTO inventory (item_name, uom, unit_price, beginning_inventory) VALUES (?, ?, ?, ?)");
if (!$stmt) {
    echo json_encode(['success' => false, 'error' => 'Prepare failed: ' . $conn->error]);
    exit;
}

// Bind parameters (s = string, d = double, i = integer)
$stmt->bind_param("ssdi", $item, $uom, $price, $begin);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $stmt->error]);
}
?>