<?php
session_start();
require_once "../db.php";

if (!isset($_SESSION["customer_id"])) {
    header("Location: login.php");
    exit;
}

$orderId = 0;

if (isset($_GET["id"])) {
    $orderId = (int) $_GET["id"];
}

if ($orderId < 1) {
    die("Invalid order number.");
}

// Get customer's order
$stmt = $conn->prepare(
    "SELECT *
     FROM orders
     WHERE id = ? AND phone = ?
     LIMIT 1"
);

$stmt->bind_param(
    "is",
    $orderId,
    $_SESSION["customer_phone"]
);

$stmt->execute();
$orderResult = $stmt->get_result();

if ($orderResult->num_rows === 0) {
    die("Order not found.");
}

$order = $orderResult->fetch_assoc();
$stmt->close();

// Get order items
$itemStmt = $conn->prepare(
    "SELECT book_title, quantity, price, subtotal
     FROM order_items
     WHERE order_id = ?"
);

$itemStmt->bind_param("i", $orderId);
$itemStmt->execute();
$items = $itemStmt->get_result();

// Get delivery assignment
$deliveryStmt = $conn->prepare(
    "SELECT da.delivery_status, da.assigned_at,
            da.updated_at, ds.full_name
     FROM delivery_assignments da
     LEFT JOIN delivery_staff ds ON ds.id = da.staff_id
     WHERE da.order_id = ?
     LIMIT 1"
);

$deliveryStmt->bind_param("i", $orderId);
$deliveryStmt->execute();
$deliveryResult = $deliveryStmt->get_result();

$delivery = null;

if ($deliveryResult->num_rows > 0) {
    $delivery = $deliveryResult->fetch_assoc();
}

$deliveryStmt->close();

// Get delivery history
$historyStmt = $conn->prepare(
    "SELECT delivery_status, staff_name, changed_at
     FROM delivery_status_history
     WHERE order_id = ?
     ORDER BY id ASC"
);

$historyStmt->bind_param("i", $orderId);
$historyStmt->execute();
$history = $historyStmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order Tracking - ETHIOPIA BOOK STORE</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f3f5f8;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 950px;
            margin: 30px auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        h1, h2 {
            color: #071a36;
        }

        .order-info, .tracking-box {
            background: #f3f6fa;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 22px;
        }

        .order-info p {
            margin: 9px 0;
        }

        .current-status {
            font-size: 20px;
            font-weight: bold;
            color: #174b80;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #071a36;
            color: white;
        }

        .back-btn {
            display: inline-block;
            background: #071a36;
            color: white;
            padding: 11px 18px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }

        .empty-message {
            padding: 15px;
            background: white;
            border-radius: 6px;
        }

        @media (max-width: 600px) {
            .container {
                padding: 15px;
            }

            table {
                font-size: 13px;
            }

            th, td {
                padding: 8px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Order Details</h1>

    <div class="order-info">

        <p>
            <strong>Order Number:</strong>
            #<?php echo (int)$order["id"]; ?>
        </p>
<p>
            <strong>Customer:</strong>
            <?php echo htmlspecialchars($order["customer_name"]); ?>
        </p>

        <p>
            <strong>Phone:</strong>
            <?php echo htmlspecialchars($order["phone"]); ?>
        </p>

        <p>
            <strong>Payment Method:</strong>
            <?php echo htmlspecialchars($order["payment_method"]); ?>
        </p>

        <p>
            <strong>Order Status:</strong>
            <?php echo htmlspecialchars($order["order_status"]); ?>
        </p>

        <p>
            <strong>Order Date:</strong>
            <?php echo htmlspecialchars($order["created_at"]); ?>
        </p>

    </div>

    <h2>Delivery Tracking</h2>

    <div class="tracking-box">

        <?php if ($delivery !== null): ?>

            <p>
                <strong>Current Delivery Status:</strong>
            </p>

            <p class="current-status">
                <?php echo htmlspecialchars($delivery["delivery_status"]); ?>
            </p>

            <p>
                <strong>Delivery Staff:</strong>
                <?php
                if (!empty($delivery["full_name"])) {
                    echo htmlspecialchars($delivery["full_name"]);
                } else {
                    echo "Not available";
                }
                ?>
            </p>

            <p>
                <strong>Assigned Date:</strong>
                <?php echo htmlspecialchars($delivery["assigned_at"]); ?>
            </p>

            <p>
                <strong>Last Updated:</strong>
                <?php echo htmlspecialchars($delivery["updated_at"]); ?>
            </p>

        <?php else: ?>

            <p class="empty-message">
                Your order has not been assigned to delivery staff yet.
                Please check again later.
            </p>

        <?php endif; ?>

    </div>

    <h2>Delivery History</h2>

    <?php if ($history->num_rows > 0): ?>

        <table>

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Delivery Status</th>
                    <th>Staff</th>
                    <th>Date and Time</th>
                </tr>
            </thead>

            <tbody>

                <?php
                $historyNumber = 0;

                while ($record = $history->fetch_assoc()):
                    $historyNumber++;
                ?>

                    <tr>
                        <td><?php echo $historyNumber; ?></td>

                        <td>
                            <?php echo htmlspecialchars($record["delivery_status"]); ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $record["staff_name"] ?? "Not available"
                            );
                            ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($record["changed_at"]); ?>
                        </td>
                    </tr>

                <?php endwhile; ?>

            </tbody>

        </table>

    <?php else: ?>

        <p class="empty-message">
            No delivery status updates have been recorded yet.
        </p>

    <?php endif; ?>

    <h2>Books in This Order</h2>

    <table>

        <thead>
            <tr>
                <th>No.</th>
                <th>Book Title</th>
                <th>Quantity</th>
                <th>Price</th>
                <th>Subtotal</th>
            </tr>
        </thead>

        <tbody>

            <?php
            $number = 0;

            if ($items->num_rows > 0):
                while ($item = $items->fetch_assoc()):
                    $number++;
            ?>

                <tr>
                    <td><?php echo $number; ?></td>

                    <td>
                        <?php echo htmlspecialchars($item["book_title"]); ?>
                    </td>

                    <td><?php echo (int)$item["quantity"]; ?></td>
[12/14/2026 6:17 PM] Eutopia: <td>
                        <?php echo number_format((float)$item["price"], 2); ?> ETB
                    </td>

                    <td>
                        <?php echo number_format((float)$item["subtotal"], 2); ?> ETB
                    </td>
                </tr>

            <?php
                endwhile;
            else:
            ?>

                <tr>
                    <td colspan="5">No book details available.</td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    <p style="text-align:right; font-size:20px; font-weight:bold;">
        Total:
        <?php echo number_format((float)$order["total_amount"], 2); ?>
        ETB
    </p>

    <a href="orders.php" class="back-btn">
        Back to My Orders
    </a>

</div>

</body>
</html>

<?php
$itemStmt->close();
$historyStmt->close();
$conn->close();
?>