<?php
session_start();
require_once "db.php";

// Get all books from database
$sql = "SELECT * FROM books ORDER BY id DESC";
$result = $conn->query($sql);

// Add book to cart
if (isset($_GET["add"])) {

    $id = (int)$_GET["add"];

    $stmt = $conn->prepare(
        "SELECT id, stock FROM books WHERE id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $bookResult = $stmt->get_result();
    $book = $bookResult->fetch_assoc();

    $stmt->close();

    if ($book) {

        if ($book["stock"] > 0) {

            if (!isset($_SESSION["cart"])) {
                $_SESSION["cart"] = [];
            }

            $currentQuantity = 0;

            if (isset($_SESSION["cart"][$id])) {
                $currentQuantity = (int)$_SESSION["cart"][$id];
            }

            if ($currentQuantity < (int)$book["stock"]) {
                $_SESSION["cart"][$id] = $currentQuantity + 1;
            }
        }
    }

    header("Location: cart.php");
    exit;
}

include "includes/header.php";
?>

<section class="container">

    <h1>Our Books</h1>

    <p>Discover your next favorite book at ETHIOPIA BOOK STORE.</p>

    <div class="book-grid">

        <?php
        if ($result && $result->num_rows > 0) {

            while ($book = $result->fetch_assoc()) {
        ?>

        <div class="book-card">

            <?php
            if (!empty($book["image"])) {
            ?>

                <img
                    src="assets/images/books/<?php echo htmlspecialchars($book["image"]); ?>"
                    alt="<?php echo htmlspecialchars($book["title"]); ?> Book Cover">

            <?php
            }
            ?>

            <h3>
                <?php echo htmlspecialchars($book["title"]); ?>
            </h3>

            <p>
                Author:
                <?php echo htmlspecialchars($book["author"]); ?>
            </p>

            <p>
                Category:
                <?php echo htmlspecialchars($book["category"] ?? ""); ?>
            </p>

            <p>
                Price:
                <?php echo number_format((float)$book["price"], 2); ?> ETB
            </p>

            <p>
                Available Stock:
                <?php echo (int)$book["stock"]; ?>
            </p>

            <?php
            if ((int)$book["stock"] > 0) {
            ?>

                <a
                    href="books.php?add=<?php echo (int)$book["id"]; ?>"
                    class="cart-btn">
                    Add to Cart
                </a>

            <?php
            } else {
            ?>

                <p style="color:red;">Out of Stock</p>

            <?php
            }
            ?>

        </div>

        <?php
            }

        } else {
        ?>

            <p>No books available at the moment.</p>

        <?php
        }
        ?>

    </div>

</section>

<?php include "includes/footer.php"; ?>