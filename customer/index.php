<?php
session_start();

if (!isset($_SESSION["customer_id"])) {
    header("Location: login.php");
    exit;
}

$customerName = $_SESSION["customer_name"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Dashboard - ETHIOPIA BOOK STORE</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f4f8;
            color: #333;
        }

        header {
            background: #071a36;
            color: white;
            padding: 20px;
            text-align: center;
        }

        .container {
            max-width: 900px;
            margin: 35px auto;
            padding: 20px;
        }

        .welcome-box {
            background: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        h1 {
            color: #071a36;
        }

        .menu {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-top: 25px;
        }

        .menu a {
            display: block;
            padding: 20px;
            background: #071a36;
            color: white;
            text-decoration: none;
            text-align: center;
            border-radius: 8px;
        }

        .menu a:hover {
            background: #174b80;
        }

        .logout {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 25px;
            background: #b42318;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<header>
    <h2>ETHIOPIA BOOK STORE</h2>
    <p>Customer Dashboard</p>
</header>

<div class="container">

    <div class="welcome-box">

        <h1>Welcome, <?php echo htmlspecialchars($customerName); ?>!</h1>

        <p>You have successfully logged in to your customer account.</p>

        <div class="menu">

            <a href="../index.php">Home</a>

            <a href="../books.php">Browse Books</a>

            <a href="../cart.php">My Shopping Cart</a>

            <a href="../checkout.php">Checkout</a>

            <a href="orders.php">My Orders</a>

            <a href="profile.php">My Profile</a>

        </div>

        <a href="logout.php" class="logout">Logout</a>

    </div>

</div>

</body>
</html>