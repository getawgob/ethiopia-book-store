<?php
require_once "auth.php";
require_once "../db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$orderId = (int)($_POST["order_id"] ?? 0);
$status = $_POST["order_status"] ?? "";

$allowedStatuses = [
    "PENDING",
    "PROCESSING",
    "COMPLETED",
    "CANCELLED"
];

if ($orderId < 1 || !in_array($status, $allowedStatuses, true)) {
    die("Invalid order information.");
}

$stmt = $conn->prepare(
    "UPDATE orders SET order_status = ? WHERE id = ?"
);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("si", $status, $orderId);

if ($stmt->execute()) {
    $stmt->close();
    header("Location: index.php?order_updated=1", true, 303);
    exit;
}

$error = $stmt->error;
$stmt->close();

die("Update failed: " . $error);
?>