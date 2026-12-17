<?php
session_start();
require_once "db.php";

$cart = $_SESSION["cart"] ?? [];

if (empty($cart)) {
    header("Location: books.php");
    exit;
}

include "includes/header.php";
?>

<section class="container">
    <h1>Checkout</h1>
    <p>Please enter your delivery information.</p>

    <form action="place_order.php" method="POST">

        <label>Full Name</label>
        <input type="text" name="customer_name" required>

        <label>Phone Number</label>
        <input type="tel" name="phone" required>

        <label>Email Address</label>
        <input type="email" name="email">

        <label>Delivery Address</label>
        <textarea name="address" rows="4" required></textarea>

        <label>Payment Method</label>
        <select name="payment_method" required>
            <option value="">Select Payment Method</option>
            <option value="Telebirr">Telebirr</option>
            <option value="CBE">CBE</option>
            <option value="Cash on Delivery">Cash on Delivery</option>
        </select>

        <button type="submit" class="cart-btn">Place Order</button>

    </form>
</section>

<?php include "includes/footer.php"; ?>