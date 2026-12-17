<?php
require_once "auth.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once "../db.php";

$sql = "SELECT
            h.id,
            h.order_id,
            h.staff_name,
            h.delivery_status,
            h.changed_by,
            h.changed_at,
            o.customer_name,
            o.phone
        FROM delivery_status_history h
        LEFT JOIN orders o ON o.id = h.order_id
        ORDER BY h.id DESC";

$result = $conn->query($sql);

include "../includes/header.php";
?>
<section class="container">

    <h1>Delivery History</h1>

    <p>View all delivery status changes and staff activity.</p>

    <table border="1" cellpadding="10" cellspacing="0" width="100%">

        <tr>
            <th>No.</th>
            <th>Order ID</th>
            <th>Customer</th>
            <th>Customer Phone</th>
            <th>Delivery Staff</th>
            <th>Status</th>
            <th>Changed By</th>
            <th>Date and Time</th>
        </tr>

        <?php if ($result && $result->num_rows > 0): ?>

            <?php $number = 0; ?>

            <?php while ($history = $result->fetch_assoc()): ?>

                <?php $number++; ?>

                <tr>
                    <td><?php echo $number; ?></td>

                    <td>
                        <?php echo (int)$history["order_id"]; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($history["customer_name"] ?? "Unknown"); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($history["phone"] ?? ""); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($history["staff_name"] ?? ""); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($history["delivery_status"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($history["changed_by"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($history["changed_at"]); ?>
                    </td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="8">No delivery history found.</td>
            </tr>

        <?php endif; ?>

    </table>

    <br>

    <a href="index.php" class="cart-btn">Back to Dashboard</a>

</section>

<?php include "../includes/footer.php"; ?>