<?php
require_once "auth.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once "../db.php";

$totalBooks = $conn->query(
    "SELECT COUNT(*) AS total FROM books"
)->fetch_assoc()["total"];

$totalOrders = $conn->query(
    "SELECT COUNT(*) AS total FROM orders"
)->fetch_assoc()["total"];

$totalCustomers = $conn->query(
    "SELECT COUNT(DISTINCT phone) AS total FROM orders"
)->fetch_assoc()["total"];

$totalRevenue = $conn->query(
    "SELECT COALESCE(SUM(total_amount), 0) AS total
     FROM orders
     WHERE order_status != 'CANCELLED'"
)->fetch_assoc()["total"];

$pendingOrders = $conn->query(
    "SELECT COUNT(*) AS total FROM orders
     WHERE order_status = 'PENDING'"
)->fetch_assoc()["total"];

$completedOrders = $conn->query(
    "SELECT COUNT(*) AS total FROM orders
     WHERE order_status = 'COMPLETED'"
)->fetch_assoc()["total"];

$cancelledOrders = $conn->query(
    "SELECT COUNT(*) AS total FROM orders
     WHERE order_status = 'CANCELLED'"
)->fetch_assoc()["total"];

$lowStockBooks = $conn->query(
    "SELECT COUNT(*) AS total FROM books
     WHERE stock <= 5"
)->fetch_assoc()["total"];

$totalAssigned = $conn->query(
    "SELECT COUNT(*) AS total FROM delivery_assignments"
)->fetch_assoc()["total"];

$totalPickedUp = $conn->query(
    "SELECT COUNT(*) AS total FROM delivery_assignments
     WHERE delivery_status = 'PICKED_UP'"
)->fetch_assoc()["total"];

$totalOnTheWay = $conn->query(
    "SELECT COUNT(*) AS total FROM delivery_assignments
     WHERE delivery_status = 'ON_THE_WAY'"
)->fetch_assoc()["total"];

$totalDelivered = $conn->query(
    "SELECT COUNT(*) AS total FROM delivery_assignments
     WHERE delivery_status = 'DELIVERED'"
)->fetch_assoc()["total"];

$totalFailed = $conn->query(
    "SELECT COUNT(*) AS total FROM delivery_assignments
     WHERE delivery_status = 'FAILED'"
)->fetch_assoc()["total"];

$recentOrders = $conn->query(
    "SELECT * FROM orders
     ORDER BY created_at DESC
     LIMIT 5"
);

$adminUsername = htmlspecialchars($_SESSION["admin_username"] ?? "Admin");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard | ETHIOPIA BOOK STORE</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f6fb;
    color: #263449;
}

.dashboard {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 255px;
    background: #071a36;
    color: white;
    padding: 28px 18px;
    flex-shrink: 0;
}

.brand {
    font-size: 21px;
    font-weight: bold;
    line-height: 1.5;
    padding: 0 12px 28px;
    border-bottom: 1px solid #263b58;
}

.brand span {
    display: block;
    color: #69b7ff;
    font-size: 12px;
    letter-spacing: 2px;
}

.nav-title {
    color: #91a4bd;
    font-size: 11px;
    font-weight: bold;
    margin: 28px 12px 12px;
    letter-spacing: 1.5px;
}

.sidebar a {
    display: block;
    text-decoration: none;
    color: #dce6f4;
    padding: 13px 14px;
    margin: 5px 0;
    border-radius: 8px;
    font-size: 14px;
    transition: 0.2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #17365d;
    color: white;
}

.sidebar a.active {
    border-left: 4px solid #49a7ff;
}

.sidebar .logout {
    margin-top: 35px;
    background: #8d2938;
    color: white;
    text-align: center;
}

.main {
    flex: 1;
    min-width: 0;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    background: white;
    padding: 20px 25px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(20, 40, 70, 0.05);
    margin-bottom: 30px;
}

.topbar h2 {
    color: #071a36;
    font-size: 22px;
}

.admin-info {
    color: #66758a;
    font-size: 14px;
}

.admin-info strong {
    color: #0b315c;
}

.welcome {
    margin-bottom: 25px;
}
 .welcome h1 {
    font-size: 27px;
    color: #071a36;
    margin-bottom: 9px;
}

.welcome p {
    color: #718096;
    font-size: 14px;
}

.section-title {
    color: #102b4d;
    font-size: 19px;
    margin: 28px 0 17px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(20, 40, 70, 0.05);
    border-bottom: 3px solid #3188d8;
}

.stat-card h3 {
    color: #718096;
    font-size: 13px;
    font-weight: normal;
    margin-bottom: 14px;
}

.stat-card .number {
    color: #102b4d;
    font-size: 27px;
    font-weight: bold;
}

.stat-card.blue { border-color: #3188d8; }
.stat-card.green { border-color: #20a477; }
.stat-card.orange { border-color: #e99b32; }
.stat-card.red { border-color: #d95365; }

.management-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
}

.management-card {
    background: white;
    padding: 21px;
    border-radius: 11px;
    text-decoration: none;
    color: #183758;
    box-shadow: 0 3px 15px rgba(20, 40, 70, 0.05);
    transition: 0.2s;
}

.management-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 7px 20px rgba(20, 40, 70, 0.10);
}

.management-card h3 {
    font-size: 15px;
    margin-bottom: 8px;
}

.management-card p {
    color: #8290a2;
    font-size: 12px;
}

.table-box {
    background: white;
    padding: 20px;
    border-radius: 12px;
    overflow-x: auto;
    box-shadow: 0 3px 15px rgba(20, 40, 70, 0.05);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 550px;
}

th {
    background: #f0f4fa;
    color: #52647b;
    font-size: 12px;
    text-align: left;
    padding: 14px;
}

td {
    padding: 14px;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
    color: #43536a;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    background: #eaf2fc;
    color: #245b94;
    font-size: 11px;
    font-weight: bold;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #8290a2;
}

.footer {
    text-align: center;
    padding: 25px 10px;
    color: #94a0b0;
    font-size: 12px;
}

@media (max-width: 1000px) {
    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .management-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {
    .dashboard {
        display: block;
    }

    .sidebar {
        width: 100%;
    }

    .main {
        padding: 16px;
    }

    .stats-grid,
    .management-grid {
        grid-template-columns: 1fr;
    }

    .welcome h1 {
        font-size: 22px;
    }
}
</style>
</head>

<body>

<div class="dashboard">

<aside class="sidebar">

    <div class="brand">
        ETHIOPIA BOOK STORE
        <span>ADMINISTRATION</span>
    </div>

    <div class="nav-title">MAIN MENU</div>

    <a href="index.php" class="active">Dashboard</a>
    <a href="books.php">Manage Books</a>
    <a href="orders.php">Manage Orders</a>
    <a href="delivery.php">Delivery Management</a>

    <div class="nav-title">DELIVERY</div>

    <a href="assign_delivery.php">Delivery Assignments</a>
    <a href="delivery_history.php">Delivery History</a>

    <div class="nav-title">ACCOUNT</div>

    <a href="logout.php" class="logout">Logout</a>

</aside>

<main class="main">

    <div class="topbar">
        <h2>Admin Dashboard</h2>
        <div class="admin-info">
            Administrator: <strong><?php echo $adminUsername; ?></strong>
        </div>
    </div>

    <div class="welcome">
        <h1>Welcome Back, <?php echo $adminUsername; ?>!</h1>
        <p>Here is an overview of your ETHIOPIA BOOK STORE.</p>
    </div>

    <h2 class="section-title">Store Overview</h2>

    <div class="stats-grid">

        <div class="stat-card blue">
            <h3>Total Books</h3>
            <div class="number"><?php echo (int)$totalBooks; ?></div>
        </div>
<div class="stat-card green">
            <h3>Total Orders</h3>
            <div class="number"><?php echo (int)$totalOrders; ?></div>
        </div>

        <div class="stat-card orange">
            <h3>Total Customers</h3>
            <div class="number"><?php echo (int)$totalCustomers; ?></div>
        </div>

        <div class="stat-card blue">
            <h3>Total Revenue</h3>
            <div class="number"><?php echo number_format((float)$totalRevenue, 2); ?> ETB</div>
        </div>

        <div class="stat-card orange">
            <h3>Pending Orders</h3>
            <div class="number"><?php echo (int)$pendingOrders; ?></div>
        </div>

        <div class="stat-card green">
            <h3>Completed Orders</h3>
            <div class="number"><?php echo (int)$completedOrders; ?></div>
        </div>

        <div class="stat-card red">
            <h3>Cancelled Orders</h3>
            <div class="number"><?php echo (int)$cancelledOrders; ?></div>
        </div>

        <div class="stat-card red">
            <h3>Low Stock Books</h3>
            <div class="number"><?php echo (int)$lowStockBooks; ?></div>
        </div>

    </div>

    <h2 class="section-title">Delivery Summary</h2>

    <div class="stats-grid">

        <div class="stat-card blue">
            <h3>Total Assigned</h3>
            <div class="number"><?php echo (int)$totalAssigned; ?></div>
        </div>

        <div class="stat-card orange">
            <h3>Picked Up</h3>
            <div class="number"><?php echo (int)$totalPickedUp; ?></div>
        </div>

        <div class="stat-card orange">
            <h3>On The Way</h3>
            <div class="number"><?php echo (int)$totalOnTheWay; ?></div>
        </div>

        <div class="stat-card green">
            <h3>Delivered</h3>
            <div class="number"><?php echo (int)$totalDelivered; ?></div>
        </div>

        <div class="stat-card red">
            <h3>Failed Deliveries</h3>
            <div class="number"><?php echo (int)$totalFailed; ?></div>
        </div>

    </div>

    <h2 class="section-title">Management</h2>

    <div class="management-grid">

        <a href="books.php" class="management-card">
            <h3>Manage Books</h3>
            <p>Add, edit and manage store books.</p>
        </a>

        <a href="orders.php" class="management-card">
            <h3>Manage Orders</h3>
            <p>View and update customer orders.</p>
        </a>

        <a href="delivery.php" class="management-card">
            <h3>Delivery Staff</h3>
            <p>Manage delivery operations.</p>
        </a>

        <a href="assign_delivery.php" class="management-card">
            <h3>Delivery Assignments</h3>
            <p>Assign orders to delivery staff.</p>
        </a>

        <a href="delivery_history.php" class="management-card">
            <h3>Delivery History</h3>
            <p>Review completed and failed deliveries.</p>
        </a>

    </div>

    <h2 class="section-title">Recent 5 Orders</h2>

    <div class="table-box">

        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Customer</th>
                    <th>Total (ETB)</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($recentOrders && $recentOrders->num_rows > 0): ?>

                <?php $displayNumber = 0; ?>

                <?php while ($order = $recentOrders->fetch_assoc()): ?>

                    <?php $displayNumber++; ?>

                    <tr>
                        <td><?php echo $displayNumber; ?></td>
                        <td><?php echo htmlspecialchars($order["customer_name"]); ?></td>
                        <td><?php echo number_format((float)$order["total_amount"], 2); ?></td>
 <td>
                            <span class="status">
                                <?php echo htmlspecialchars($order["order_status"]); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($order["created_at"]); ?></td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5" class="empty">No orders found.</td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

    <div class="footer">
        ETHIOPIA BOOK STORE &copy; 2026. Admin Control Panel.
    </div>

</main>
</div>

</body>
</html>