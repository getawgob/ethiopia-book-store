<?php
require_once "auth.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once "../db.php";

$error = "";

// Assign order to delivery staff
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $orderId = (int)($_POST["order_id"] ?? 0);
$staffId = (int)($_POST["staff_id"] ?? 0);

    if ($error === "") {

        // Check whether the order exists
        $orderCheck = $conn->prepare(
            "SELECT id FROM orders WHERE id = ?"
        );

        $orderCheck->bind_param("i", $orderId);
        $orderCheck->execute();

        $orderResult = $orderCheck->get_result();
        $orderExists = $orderResult->num_rows > 0;

        $orderCheck->close();

        // Check whether staff exists and is active
        $staffCheck = $conn->prepare(
            "SELECT id FROM delivery_staff
             WHERE id = ? AND status = 'ACTIVE'"
        );

        $staffCheck->bind_param("i", $staffId);
        $staffCheck->execute();

        $staffResult = $staffCheck->get_result();
        $staffExists = $staffResult->num_rows > 0;

        $staffCheck->close();

        if (!$orderExists) {
            $error = "Selected order does not exist.";
        }

        if (!$staffExists) {
            $error = "Selected delivery staff is not active.";
        }

        if ($error === "") {

            // Check whether this order already has an assignment
            $assignmentCheck = $conn->prepare(
                "SELECT id FROM delivery_assignments
                 WHERE order_id = ?"
            );

            $assignmentCheck->bind_param("i", $orderId);
            $assignmentCheck->execute();

            $assignmentResult = $assignmentCheck->get_result();
            $alreadyAssigned = $assignmentResult->num_rows > 0;

            $assignmentCheck->close();

            if ($alreadyAssigned) {

                // Update existing assignment
                $stmt = $conn->prepare(
                    "UPDATE delivery_assignments
                     SET staff_id = ?, delivery_status = 'ASSIGNED'
                     WHERE order_id = ?"
                );

                $stmt->bind_param("ii", $staffId, $orderId);

            } else {

                // Create new assignment
                $stmt = $conn->prepare(
                    "INSERT INTO delivery_assignments
                     (order_id, staff_id)
                     VALUES (?, ?)"
                );

                $stmt->bind_param("ii", $orderId, $staffId);
            }

            if ($stmt->execute()) {
                $stmt->close();

                header("Location: assign_delivery.php?success=1");
                exit;
            } else {
                $error = "Could not assign this order.";
            }

            $stmt->close();
        }
    }
}

// Get orders
$orders = $conn->query(
    "SELECT id, customer_name, phone, total_amount, order_status
     FROM orders
     ORDER BY id DESC"
);

// Get active delivery staff
$staffList = $conn->query(
    "SELECT id, full_name, phone
     FROM delivery_staff
     WHERE status = 'ACTIVE'
     ORDER BY full_name ASC"
);

// Get existing assignments
$assignments = $conn->query(
    "SELECT
        delivery_assignments.id,
        orders.id AS order_id,
        orders.customer_name,
        orders.phone,
        delivery_staff.full_name AS staff_name,
        delivery_staff.phone AS staff_phone,
        delivery_assignments.delivery_status,
        delivery_assignments.assigned_at
     FROM delivery_assignments
     INNER JOIN orders
        ON delivery_assignments.order_id = orders.id
     INNER JOIN delivery_staff
        ON delivery_assignments.staff_id = delivery_staff.id
     ORDER BY delivery_assignments.id DESC"
);

include "../includes/header.php";
?>

<section class="container">

    <h1>Assign Orders to Delivery Staff</h1>
<p>Assign customer orders to active delivery staff.</p>

    <?php if (isset($_GET["success"])): ?>
        <p style="color:green;">
            Order assigned successfully!
        </p>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <p style="color:red;">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <h2>New Delivery Assignment</h2>

    <form method="POST" action="assign_delivery.php">

        <label>Select Order</label><br>

        <select name="order_id" required>

            <option value="">Choose an Order</option>

            <?php if ($orders && $orders->num_rows > 0): ?>

                <?php while ($order = $orders->fetch_assoc()): ?>

                    <option value="<?php echo (int)$order["id"]; ?>">
                        Order #<?php echo (int)$order["id"]; ?>
                        -
                        <?php echo htmlspecialchars($order["customer_name"]); ?>
                        -
                        <?php echo htmlspecialchars($order["order_status"]); ?>
                    </option>

                <?php endwhile; ?>

            <?php endif; ?>

        </select>

        <br><br>

        <label>Select Delivery Staff</label><br>

        <select name="staff_id" required>

            <option value="">Choose Delivery Staff</option>

            <?php if ($staffList && $staffList->num_rows > 0): ?>

                <?php while ($staff = $staffList->fetch_assoc()): ?>

                    <option value="<?php echo (int)$staff["id"]; ?>">
                        <?php echo htmlspecialchars($staff["full_name"]); ?>
                        -
                        <?php echo htmlspecialchars($staff["phone"]); ?>
                    </option>

                <?php endwhile; ?>

            <?php endif; ?>

        </select>

        <br><br>

        <button type="submit">Assign Order</button>

    </form>

    <hr>

    <h2>Delivery Assignments</h2>

    <table border="1" cellpadding="10" cellspacing="0" width="100%">

        <tr>
            <th>No.</th>
            <th>Order</th>
            <th>Customer</th>
            <th>Customer Phone</th>
            <th>Delivery Staff</th>
            <th>Staff Phone</th>
            <th>Delivery Status</th>
            <th>Assigned Date</th>
        </tr>

        <?php if ($assignments && $assignments->num_rows > 0): ?>

            <?php $number = 0; ?>

            <?php while ($assignment = $assignments->fetch_assoc()): ?>

                <?php $number++; ?>

                <tr>

                    <td><?php echo $number; ?></td>

                    <td>
                        #<?php echo (int)$assignment["order_id"]; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($assignment["customer_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($assignment["phone"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($assignment["staff_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($assignment["staff_phone"]); ?>
                    </td>

                    <td>
    <?php
    $status = $assignment["delivery_status"];

    $statusColor = "#071a36";

    if ($status === "ASSIGNED") {
        $statusColor = "#1976d2";
    }

    if ($status === "PICKED_UP") {
        $statusColor = "#ef6c00";
    }

    if ($status === "ON_THE_WAY") {
        $statusColor = "#00897b";
    }

    if ($status === "DELIVERED") {
        $statusColor = "#2e7d32";
    }

    if ($status === "FAILED") {
        $statusColor = "#d32f2f";
    }
    ?>

    <span style="
        background: <?php echo $statusColor; ?>;
        color: white;
        padding: 6px 10px;
        border-radius: 5px;
        font-weight: bold;
        display: inline-block;
    ">
        <?php echo htmlspecialchars($status); ?>
    </span>
</td>

                    <td>
                        <?php echo htmlspecialchars($assignment["assigned_at"]); ?>
                    </td>

                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="8">No delivery assignments found.</td>
            </tr>

        <?php endif; ?>

    </table>

    <br>

    <a href="index.php" class="cart-btn">
        Back to Dashboard
    </a>

</section>

<?php include "../includes/footer.php"; ?>