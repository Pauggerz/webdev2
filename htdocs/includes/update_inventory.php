<?php
include 'db.php';
header('Content-Type: application/json');

// Ensure required fields are provided
$requiredFields = ['id', 'item_name', 'uom', 'unit_price', 'beginning_inventory'];
foreach ($requiredFields as $field) {
    if (!isset($_POST[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => "Missing field: $field"]);
        exit;
    }
}

// Sanitize & validate input
$id = intval($_POST['id']);
$item_name = trim($_POST['item_name']);
$uom = trim($_POST['uom']);
$unit_price = floatval($_POST['unit_price']);
$beginning_inventory = floatval($_POST['beginning_inventory']);

if (
    $id <= 0 || $item_name === '' || $uom === '' ||
    $unit_price < 0 || $beginning_inventory < 0
) {
    http_response_code(422); // Unprocessable Entity
    echo json_encode(['success' => false, 'error' => 'Invalid input values.']);
    exit;
}

// Prepare and execute query
$stmt = $conn->prepare("
    UPDATE inventory 
    SET item_name = ?, uom = ?, unit_price = ?, beginning_inventory = ? 
    WHERE id = ?
");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param("ssdii", $item_name, $uom, $unit_price, $beginning_inventory, $id);
if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $stmt->error]);
}

$stmt->close();
?>
