<?php
session_start();
require_once "db.php";

$orderId = $_SESSION["last_order_id"] ?? null;

if (!$orderId) {
    header("Location: index.php");
    exit;
}

$stmt = $conn->prepare(
    "SELECT customer_name, total_amount, payment_method, order_status
     FROM orders WHERE id = ?"
);

$stmt->bind_param("i", $orderId);
$stmt->execute();

$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header("Location: index.php");
    exit;
}

include "includes/header.php";
?>

<section class="container">
    <div class="book-card">
        <h1>Order Placed Successfully!</h1>

        <p>Thank you, <?php echo htmlspecialchars($order["customer_name"]); ?>!</p>

        <h3>Order Number: #<?php echo $orderId; ?></h3>

        <p>Total Amount:
            <?php echo number_format($order["total_amount"], 2); ?> ETB
        </p>

        <p>Payment Method:
            <?php echo htmlspecialchars($order["payment_method"]); ?>
        </p>

        <p>Order Status:
            <?php echo htmlspecialchars($order["order_status"]); ?>
        </p>

        <a href="books.php" class="cart-btn">Continue Shopping</a>
    </div>
</section>

<?php include "includes/footer.php"; ?>