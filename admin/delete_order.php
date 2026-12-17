<?php
require_once "auth.php";
require_once "../db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: orders.php");
    exit;
}

$orderId = (int)($_POST["order_id"] ?? 0);

if ($orderId < 1) {
    die("Invalid order ID.");
}
$stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $orderId);

if ($stmt->execute()) {
    $stmt->close();
    header("Location: orders.php?deleted=1");
    exit;
}

die("Delete failed: " . $stmt->error);
?>