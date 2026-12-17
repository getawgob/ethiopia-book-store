<?php
session_start();
require_once "db.php";

$books = [
    1 => ["title" => "Atomic Habits", "price" => 850, "image" => "atomic_habits.jpg"],
    2 => ["title" => "Rich Dad Poor Dad", "price" => 700, "image" => "rich_dad_poor_dad.jpg"],
    3 => ["title" => "The Alchemist", "price" => 600, "image" => "the_alchemist.jpg"],
    4 => ["title" => "Think and Grow Rich", "price" => 750, "image" => "think_and_grow_rich.jpg"]
];

if (isset($_GET["remove"])) {
    $id = (int) $_GET["remove"];
    unset($_SESSION["cart"][$id]);
    header("Location: cart.php");
    exit;
}

if (isset($_GET["increase"])) {
    $id = (int) $_GET["increase"];
    if (isset($_SESSION["cart"][$id], $books[$id])) {
        $_SESSION["cart"][$id]++;
    }
    header("Location: cart.php");
    exit;
}

if (isset($_GET["decrease"])) {
    $id = (int) $_GET["decrease"];
    if (isset($_SESSION["cart"][$id])) {
        $_SESSION["cart"][$id]--;
        if ($_SESSION["cart"][$id] <= 0) {
            unset($_SESSION["cart"][$id]);
        }
    }
    header("Location: cart.php");
    exit;
}

$cart = $_SESSION["cart"] ?? [];
$total = 0;

include "includes/header.php";
?>

<section class="container">
    <h1>My Shopping Cart</h1>

    <?php if (empty($cart)): ?>
        <div class="book-card">
            <h3>Your Shopping Cart Is Empty</h3>
            <a href="books.php" class="cart-btn">Continue Shopping</a>
        </div>

    <?php else: ?>

        <div class="book-grid">
            <?php foreach ($cart as $id => $quantity): ?>
                <?php
                if (!isset($books[$id])) continue;
                $book = $books[$id];
                $subtotal = $book["price"] * $quantity;
                $total += $subtotal;
                ?>

                <div class="book-card">
                    <img src="assets/images/books/<?php echo htmlspecialchars($book["image"]); ?>"
                         alt="<?php echo htmlspecialchars($book["title"]); ?>">

                    <h3><?php echo htmlspecialchars($book["title"]); ?></h3>
                    <p>Price: <?php echo $book["price"]; ?> ETB</p>
                    <p>Quantity: <?php echo $quantity; ?></p>
                    <p>Subtotal: <?php echo $subtotal; ?> ETB</p>

                    <a href="cart.php?decrease=<?php echo $id; ?>" class="cart-btn">−</a>
                    <a href="cart.php?increase=<?php echo $id; ?>" class="cart-btn">+</a>
                    <a href="cart.php?remove=<?php echo $id; ?>" class="cart-btn">Remove</a>
                </div>
            <?php endforeach; ?>
        </div>

        <h2>Total: <?php echo $total; ?> ETB</h2>
        <a href="books.php" class="cart-btn">Continue Shopping</a>
        <a href="checkout.php" class="cart-btn">Proceed to Checkout</a>

    <?php endif; ?>
</section>

<?php include "includes/footer.php"; ?>