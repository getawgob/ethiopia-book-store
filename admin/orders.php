<?php
require_once "auth.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once "../db.php";

$sql = "SELECT * FROM orders ORDER BY created_at DESC";
$result = $conn->query($sql);

include "../includes/header.php";
?>
<section class="container">

    <h1>Admin - Orders Management</h1>

    <p>View, update and delete customer orders.</p>

    <table border="1" cellpadding="10" cellspacing="0" width="100%">

        <thead>
            <tr>
                <th>No.</th>
                <th>Customer</th>
                <th>Phone</th>
                <th>Payment</th>
                <th>Total (ETB)</th>
                <th>Status</th>
                <th>Update Status</th>
                <th>Delete</th>
                <th>Date</th>
            </tr>
        </thead>

        <tbody>

            <?php if ($result && $result->num_rows > 0): ?>

                <?php $displayNumber = 0; ?>

                <?php while ($order = $result->fetch_assoc()): ?>

                    <?php $displayNumber++; ?>

                    <tr>

                        <td>
                            <?php echo $displayNumber; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($order["customer_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($order["phone"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($order["payment_method"]); ?>
                        </td>

                        <td>
                            <?php echo number_format((float)$order["total_amount"], 2); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($order["order_status"]); ?>
                        </td>

                        <td>

                            <form action="update_order.php" method="POST">

                                <input type="hidden" name="order_id"
                                    value="<?php echo (int)$order["id"]; ?>">

                                <select name="order_status" required>
                                    <option value="PENDING">PENDING</option>
                                    <option value="PROCESSING">PROCESSING</option>
                                    <option value="COMPLETED">COMPLETED</option>
                                    <option value="CANCELLED">CANCELLED</option>
                                </select>

                                <button type="submit">Update</button>

                            </form>

                        </td>

                        <td>

                            <form action="delete_order.php" method="POST"
                                onsubmit="return confirm('Are you sure you want to delete this order?');">

                                <input type="hidden" name="order_id"
                                    value="<?php echo (int)$order["id"]; ?>">

                                <button type="submit">Delete</button>

                            </form>

                        </td>

                        <td>
                            <?php echo htmlspecialchars($order["created_at"]); ?>
                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="9">No orders found.</td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</section>

<?php include "../includes/footer.php"; ?>