<?php
require_once "auth.php";
require_once "../db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST["title"]);
    $author = trim($_POST["author"]);
    $category = trim($_POST["category"]);
    $description = trim($_POST["description"]);
    $price = $_POST["price"];
    $stock = $_POST["stock"];
    $image = trim($_POST["image"]);

    $missing = false;

    if ($title == "") {
        $missing = true;
    }

    if ($author == "") {
        $missing = true;
    }

    if ($price == "") {
        $missing = true;
    }

    if ($stock == "") {
        $missing = true;
    }

    if ($missing == true) {
        $error = "Please fill in all required fields.";
    }

    if ($missing == false) {

        if (!is_numeric($price)) {
            $error = "Invalid price.";
        }

        if (!is_numeric($stock)) {
            $error = "Invalid stock quantity.";
        }

        if ($error == "") {

            $price = (float)$price;
            $stock = (int)$stock;

            if ($price < 0) {
                $error = "Price cannot be negative.";
            }

            if ($stock < 0) {
                $error = "Stock cannot be negative.";
            }
        }
    }

    if ($error == "") {

        $sql = "INSERT INTO books
        (title, author, category, description, price, stock, image)
        VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if ($stmt) {

            $stmt->bind_param(
                "ssssdis",
                $title,
                $author,
                $category,
                $description,
                $price,
                $stock,
                $image
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: books.php?added=1");
                exit;
            }

            $error = "Database Error: " . $stmt->error;
            $stmt->close();

        } else {
            $error = "Database Error: " . $conn->error;
        }
    }
}

include "../includes/header.php";
?>

<style>
.add-container {
    max-width: 800px;
    margin: 40px auto;
    padding: 30px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.10);
}

.add-container h1 {
    background: #071a36;
    color: white;
    padding: 22px;
    border-radius: 8px;
}

.add-container label {
    display: block;
    margin-top: 18px;
    font-weight: bold;
    color: #071a36;
}

.add-container input,
.add-container textarea {
    width: 100%;
    padding: 13px;
    margin-top: 8px;
    border: 1px solid #ccc;
    border-radius: 6px;
    box-sizing: border-box;
}

.add-container button {
    margin-top: 25px;
    padding: 13px 25px;
    background: #071a36;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

.cancel {
    display: inline-block;
    margin-left: 10px;
    padding: 13px 25px;
    background: #eee;
    color: #071a36;
    text-decoration: none;
    border-radius: 6px;
}

.error-message {
    color: #b00020;
    background: #ffe8e8;
    padding: 12px;
    border-radius: 6px;
}
</style>

<div class="add-container">

    <h1>Add New Book</h1>
    <p>ETHIOPIA BOOK STORE - Admin Control Panel</p>

    <?php
    if ($error != "") {
        echo '<p class="error-message">';
        echo htmlspecialchars($error);
        echo '</p>';
    }
    ?>

    <form method="POST">

        <label>Book Title *</label>
        <input type="text" name="title" required>

        <label>Author Name *</label>
        <input type="text" name="author" required>

        <label>Category</label>
        <input type="text" name="category">

        <label>Description</label>
        <textarea name="description" rows="4"></textarea>

        <label>Price (ETB) *</label>
        <input type="number" name="price" min="0" step="0.01" required>

        <label>Stock Quantity *</label>
        <input type="number" name="stock" min="0" required>
<label>Image Filename</label>
        <input type="text" name="image" placeholder="book.jpg">

        <button type="submit">Save Book</button>

        <a href="books.php" class="cancel">Cancel</a>

    </form>

</div>

<?php include "../includes/footer.php"; ?>