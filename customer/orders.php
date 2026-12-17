 <?php
session_start();

require_once "../db.php";

if (!isset($_SESSION["customer_id"])) {
    header("Location: login.php");
    exit;
}

$customerPhone = $_SESSION["customer_phone"];

$stmt = $conn->prepare(
    "SELECT id, payment_method, total_amount,
            order_status, created_at
     FROM orders
     WHERE phone = ?
     ORDER BY id DESC"
);

$stmt->bind_param("s", $customerPhone);
$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Orders - ETHIOPIA BOOK STORE</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f4f8;
        }

        header {
            background: #071a36;
            color: white;
            padding: 20px;
            text-align: center;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 15px;
        }

        .orders-box {
            background: white;
            padding: 25px;
            border-radius: 10px;
            overflow-x: auto;
        }

        h1 {
            color: #071a36;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            min-width: 800px;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #071a36;
            color: white;
        }

        .status {
            font-weight: bold;
        }

        .pending {
            color: #d97706;
        }

        .processing {
            color: #2563eb;
        }

        .completed {
            color: #16803c;
        }

        .cancelled {
            color: #dc2626;
        }

        .details-btn {
            display: inline-block;
            padding: 8px 12px;
            background: #174b80;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .details-btn:hover {
            background: #071a36;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 11px 20px;
            background: #071a36;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .empty {
            padding: 20px;
            background: #f2f4f8;
            text-align: center;
            border-radius: 6px;
        }
    </style>
</head>

<body>

<header>
    <h2>ETHIOPIA BOOK STORE</h2>
    <p>My Orders</p>
</header>

<div class="container">

    <div class="orders-box">

        <h1>My Orders</h1>

        <p>
            Welcome,
            <?php echo htmlspecialchars($_SESSION["customer_name"]); ?>
        </p>

        <?php if ($result->num_rows > 0): ?>

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Order Number</th>
                        <th>Payment Method</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Order Date</th>
                        <th>Details</th>
                    </tr>
                </thead>

                <tbody>

                    <?php
                    $number = 0;
                    ?>

                    <?php while ($order = $result->fetch_assoc()): ?>

                        <?php
                        $number++;

                        $statusClass = strtolower(
                            $order["order_status"]
                        );
                        ?>

                        <tr>

                            <td>
                                <?php echo $number; ?>
                            </td>
<td>
                                #<?php echo (int)$order["id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars(
                                    $order["payment_method"]
                                ); ?>
                            </td>

                            <td>
                                <?php echo number_format(
                                    (float)$order["total_amount"],
                                    2
                                ); ?> ETB
                            </td>

                            <td>
                                <span class="status <?php echo htmlspecialchars($statusClass); ?>">
                                    <?php echo htmlspecialchars(
                                        $order["order_status"]
                                    ); ?>
                                </span>
                            </td>

                            <td>
                                <?php echo htmlspecialchars(
                                    $order["created_at"]
                                ); ?>
                            </td>

                            <td>
                                <a
                                    href="order_details.php?id=<?php echo (int)$order["id"]; ?>"
                                    class="details-btn"
                                >
                                    View Details
                                </a>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">
                <p>You have not placed any orders yet.</p>
                <a href="../books.php">Browse Books</a>
            </div>

        <?php endif; ?>

        <a href="index.php" class="back-link">
            Back to Dashboard
        </a>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>