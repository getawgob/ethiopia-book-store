<?php
session_start();

require_once "db.php";

// Check request method
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: checkout.php");
    exit;
}

// Get shopping cart
$cart = $_SESSION["cart"] ?? [];

if (empty($cart)) {
    header("Location: books.php");
    exit;
}

// Get customer information
$name = trim($_POST["customer_name"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$email = trim($_POST["email"] ?? "");
$address = trim($_POST["address"] ?? "");
$payment = trim($_POST["payment_method"] ?? "");

// Validate required fields
$error = false;

if ($name === "") {
    $error = true;
}

if ($phone === "") {
    $error = true;
}

if ($address === "") {
    $error = true;
}

if ($payment === "") {
    $error = true;
}

if ($error) {
    die("Please complete all required fields.");
}

// Validate payment method
$allowedPayments = [
    "Telebirr",
    "CBE",
    "Cash on Delivery"
];

if (!in_array($payment, $allowedPayments, true)) {
    die("Invalid payment method.");
}

// Start database transaction
$conn->begin_transaction();

try {

    $total = 0;
    $cartItems = [];

    // Get real book information from database
    $bookStmt = $conn->prepare(
        "SELECT id, title, price, stock
         FROM books
         WHERE id = ?
         FOR UPDATE"
    );

    foreach ($cart as $id => $quantity) {

        $bookId = (int)$id;

        if ($bookId < 1) {
            throw new Exception("Invalid book ID.");
        }

        if (!is_numeric($quantity)) {
            throw new Exception("Invalid quantity.");
        }

        $quantity = (int)$quantity;

        if ($quantity < 1) {
            throw new Exception("Invalid quantity.");
        }

        $bookStmt->bind_param("i", $bookId);
        $bookStmt->execute();

        $result = $bookStmt->get_result();

        if ($result->num_rows !== 1) {
            throw new Exception("A selected book was not found.");
        }

        $book = $result->fetch_assoc();

        if ($quantity > (int)$book["stock"]) {
            throw new Exception(
                "Not enough stock for " . $book["title"]
            );
        }

        $price = (float)$book["price"];
        $subtotal = $price * $quantity;

        $total += $subtotal;

        $cartItems[] = [
            "book_id" => (int)$book["id"],
            "title" => $book["title"],
            "quantity" => $quantity,
            "price" => $price,
            "subtotal" => $subtotal
        ];
    }

    $bookStmt->close();

    // Insert main order
    $orderStmt = $conn->prepare(
        "INSERT INTO orders
        (
            customer_name,
            phone,
            email,
            address,
            payment_method,
            total_amount
        )
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    $orderStmt->bind_param(
        "sssssd",
        $name,
        $phone,
        $email,
        $address,
        $payment,
        $total
    );

    if (!$orderStmt->execute()) {
        throw new Exception("Unable to save order.");
    }

    $orderId = $conn->insert_id;

    $orderStmt->close();

    // Insert order items
    $itemStmt = $conn->prepare(
        "INSERT INTO order_items
        (
            order_id,
            book_id,
            book_title,
            quantity,
            price,
            subtotal
        )
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    // Reduce book stock
    $stockStmt = $conn->prepare(
        "UPDATE books
         SET stock = stock - ?
         WHERE id = ?"
    );

    foreach ($cartItems as $item) {

        $itemStmt->bind_param(
            "iisidd",
            $orderId,
            $item["book_id"],
            $item["title"],
            $item["quantity"],
            $item["price"],
            $item["subtotal"]
        );

        if (!$itemStmt->execute()) {
            throw new Exception("Unable to save order items.");
        }

        $stockStmt->bind_param(
            "ii",
            $item["quantity"],
            $item["book_id"]
        );
 if (!$stockStmt->execute()) {
            throw new Exception("Unable to update book stock.");
        }
    }

    $itemStmt->close();
    $stockStmt->close();

    // Complete transaction
    $conn->commit();

    $_SESSION["last_order_id"] = $orderId;

    unset($_SESSION["cart"]);

    header("Location: order_success.php");
    exit;

} catch (Exception $e) {

    $conn->rollback();

    die("Order failed: " . htmlspecialchars($e->getMessage()));
}

?>