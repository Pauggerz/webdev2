<?php
session_start();
include '../includes/db.php';
include '../includes/check_access.php';
require_role(['admin', 'manager', 'staff']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inventory_id = $_POST['inventory_id'];
    $type = $_POST['type']; // incoming or outgoing
    $quantity = $_POST['quantity'];
    $date = $_POST['date'];
    $updated_by = $_SESSION['username'];

    if (!in_array($type, ['incoming', 'outgoing'])) {
        die("Invalid type");
    }

    // Sanitize and validate inputs
    if (!is_numeric($quantity) || $quantity < 0) {
        die("Invalid quantity");
    }

    if (!strtotime($date)) {
        die("Invalid date");
    }

    $table = $type === 'incoming' ? 'incoming_logs' : 'outgoing_logs';

    $stmt = $conn->prepare("INSERT INTO $table (inventory_id, quantity, date, updated_by) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("idss", $inventory_id, $quantity, $date, $updated_by);

    if ($stmt->execute()) {
        header("Location: input-inventory.php?success=1");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }
} else {
    header("Location: input-inventory.php");
    exit();
}
?>