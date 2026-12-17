<?php
session_start();

require_once "../db.php";

if (!isset($_SESSION["delivery_staff_id"])) {
    header("Location: login.php");
    exit;
}

$staffId = (int) $_SESSION["delivery_staff_id"];
$staffName = $_SESSION["delivery_staff_name"];

$stmt = $conn->prepare(
    "SELECT
        da.id AS assignment_id,
        da.delivery_status,
        da.assigned_at,
        o.id AS order_id,
        o.customer_name,
        o.phone,
        o.address,
        o.payment_method,
        o.total_amount
    FROM delivery_assignments da
    INNER JOIN orders o ON da.order_id = o.id
    WHERE da.staff_id = ?
    ORDER BY da.assigned_at DESC"
);

$stmt->bind_param("i", $staffId);
$stmt->execute();

$result = $stmt->get_result();
$totalAssignments = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Dashboard - ETHIOPIA BOOK STORE</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f4f8;
            color: #333;
        }

        .header {
            background: #071a36;
            color: white;
            padding: 20px 3%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header h1 {
            margin: 0;
        }

        .logout {
            display: inline-block;
            padding: 11px 18px;
            background: #dc3545;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .container {
            width: 94%;
            max-width: 1150px;
            margin: 30px auto;
        }

        .welcome, .table-box {
            background: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        .summary {
            background: #174b80;
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1250px;
        }

        .table-box {
            overflow-x: auto;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #071a36;
            color: white;
        }

        select, input {
            padding: 9px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin-bottom: 8px;
        }

        input[type="text"] {
            width: 130px;
        }

        button {
            padding: 9px 13px;
            background: #071a36;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #174b80;
        }

        .send-button {
            background: #087b45;
        }

        .verify-button {
            background: #174b80;
        }

        .status {
            font-weight: bold;
            color: #174b80;
        }

        .empty {
            padding: 25px;
            text-align: center;
            color: #666;
        }

        .message {
            padding: 12px;
            background: #e5f5e9;
            color: #176b35;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .error {
            padding: 12px;
            background: #fde8e8;
            color: #a12626;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .otp-box {
            min-width: 180px;
        }
    </style>
</head>

<body>
<header class="header">
    <div>
        <h1>Delivery Staff Dashboard</h1>
        <p>ETHIOPIA BOOK STORE</p>
    </div>

    <a
        href="logout.php"
        class="logout"
        onclick="return confirm('Are you sure you want to logout?');"
    >
        Logout
    </a>
</header>

<main class="container">

    <section class="welcome">
        <h2>Welcome, <?php echo htmlspecialchars($staffName); ?>!</h2>
        <p>Here are the orders assigned to you.</p>
    </section>

    <?php if (isset($_GET["updated"])): ?>
        <div class="message">
            Delivery status updated successfully.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET["otp_sent"])): ?>
        <div class="message">
            OTP has been sent to the customer's phone.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET["delivered"])): ?>
        <div class="message">
            OTP verified successfully. Delivery completed.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET["otp_error"])): ?>
        <div class="error">
            <?php
            $otpError = $_GET["otp_error"];

            if ($otpError === "invalid") {
                echo "Please enter a valid six-digit OTP.";
            } elseif ($otpError === "assignment") {
                echo "This delivery assignment could not be found.";
            } elseif ($otpError === "status") {
                echo "OTP is only available when status is ON_THE_WAY.";
            } elseif ($otpError === "expired") {
                echo "No active OTP found. Please send a new OTP.";
            } elseif ($otpError === "wrong") {
                echo "Incorrect or expired OTP. Please try again.";
            } else {
                echo "OTP operation failed. Please try again.";
            }
            ?>
        </div>
    <?php endif; ?>

    <section class="summary">
        <h2>My Assigned Orders</h2>
        <h1><?php echo $totalAssignments; ?></h1>
    </section>

    <section class="table-box">

        <h2>Delivery Orders</h2>

        <?php if ($totalAssignments > 0): ?>

            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Order No.</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Payment</th>
                        <th>Total</th>
                        <th>Current Status</th>
                        <th>Update Status</th>
                        <th>OTP Verification</th>
                    </tr>
                </thead>

                <tbody>

                    <?php
                    $number = 0;

                    while ($order = $result->fetch_assoc()):
                        $number++;
                    ?>

                        <tr>
                            <td><?php echo $number; ?></td>

                            <td>
                                <?php echo (int)$order["order_id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($order["customer_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($order["phone"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($order["address"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($order["payment_method"]); ?>
                            </td>

                            <td>
                                <?php
                                echo number_format(
                                    (float)$order["total_amount"],
                                    2
                                );
                                ?> ETB
                            </td>
<td class="status">
                                <?php echo htmlspecialchars($order["delivery_status"]); ?>
                            </td>

                            <td>

                                <?php if (
                                    $order["delivery_status"] !== "DELIVERED"
                                ): ?>

                                    <form method="POST" action="update_status.php">

                                        <input
                                            type="hidden"
                                            name="assignment_id"
                                            value="<?php echo (int)$order["assignment_id"]; ?>"
                                        >

                                        <select name="delivery_status" required>
                                            <option value="PICKED_UP">PICKED_UP</option>
                                            <option value="ON_THE_WAY">ON_THE_WAY</option>
                                            <option value="FAILED">FAILED</option>
                                        </select>

                                        <br>

                                        <button type="submit">
                                            Update
                                        </button>

                                    </form>

                                <?php else: ?>

                                    Delivery Completed

                                <?php endif; ?>

                            </td>

                            <td class="otp-box">

                                <?php if (
                                    $order["delivery_status"] === "ON_THE_WAY"
                                ): ?>

                                    <form method="POST" action="send_otp.php">

                                        <input
                                            type="hidden"
                                            name="assignment_id"
                                            value="<?php echo (int)$order["assignment_id"]; ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="send-button"
                                            onclick="return confirm('Send a new OTP to the customer?');"
                                        >
                                            Send OTP
                                        </button>

                                    </form>

                                    <hr>

                                    <form method="POST" action="verify_otp.php">

                                        <input
                                            type="hidden"
                                            name="assignment_id"
                                            value="<?php echo (int)$order["assignment_id"]; ?>"
                                        >

                                        <input
                                            type="text"
                                            name="otp_code"
                                            placeholder="6-digit OTP"
                                            maxlength="6"
                                            pattern="[0-9]{6}"
                                            inputmode="numeric"
                                            autocomplete="off"
                                            required
                                        >

                                        <br>

                                        <button
                                            type="submit"
class="verify-button"
                                            onclick="return confirm('Verify the customer OTP and complete this delivery?');"
                                        >
                                            Verify & Complete
                                        </button>

                                    </form>

                                <?php elseif (
                                    $order["delivery_status"] === "DELIVERED"
                                ): ?>

                                    <strong>Verified and Delivered</strong>

                                <?php else: ?>

                                    <span>Available when ON_THE_WAY</span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                </tbody>
            </table>

        <?php else: ?>

            <div class="empty">
                <p>No orders have been assigned to you yet.</p>
            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>