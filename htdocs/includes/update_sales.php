<?php
include 'db.php';

$data = json_decode(file_get_contents("php://input"), true);
$id = intval($data['id'] ?? 0);
$quantity = intval($data['quantity'] ?? -1);

if ($id > 0 && $quantity >= 0) {
    $stmt = $conn->prepare("UPDATE sales SET quantity = ? WHERE id = ?");
    $stmt->bind_param("ii", $quantity, $id);
    $success = $stmt->execute();
    echo json_encode(['success' => $success]);
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
}
?>