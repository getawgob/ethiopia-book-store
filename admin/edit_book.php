<?php
require_once "auth.php";
require_once "../db.php";

$error = "";
$book = null;

$id = 0;

if (isset($_GET["id"])) {
    $id = (int)$_GET["id"];
}

if ($id <= 0) {
    die("Invalid Book ID.");
}

// Get book information
$stmt = $conn->prepare("SELECT * FROM books WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$book = $result->fetch_assoc();
$stmt->close();
if (!$book) {
    die("Book not found.");
}

// Update book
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

        $sql = "UPDATE books SET
            title = ?,
            author = ?,
            category = ?,
            description = ?,
            price = ?,
            stock = ?,
            image = ?
            WHERE id = ?";

        $stmt = $conn->prepare($sql);

        if ($stmt) {

            $stmt->bind_param(
                "ssssdisi",
                $title,
                $author,
                $category,
                $description,
                $price,
                $stock,
                $image,
                $id
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: books.php?updated=1");
                exit;
            }

            $error = "Database Error: " . $stmt->error;
            $stmt->close();

        } else {
            $error = "Database Error: " . $conn->error;
        }
    }

    // Keep entered values on the form
    $book["title"] = $title;
    $book["author"] = $author;
    $book["category"] = $category;
    $book["description"] = $description;
    $book["price"] = $price;
    $book["stock"] = $stock;
    $book["image"] = $image;
}

include "../includes/header.php";
?>

<style>
.edit-container {
    max-width: 800px;
    margin: 40px auto;
    padding: 30px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.10);
}

.edit-container h1 {
    background: #071a36;
    color: white;
    padding: 22px;
    border-radius: 8px;
}

.edit-container label {
    display: block;
    margin-top: 18px;
    font-weight: bold;
    color: #071a36;
}

.edit-container input,
.edit-container textarea {
    width: 100%;
    padding: 13px;
    margin-top: 8px;
    border: 1px solid #ccc;
    border-radius: 6px;
    box-sizing: border-box;
}

.edit-container button {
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
</style>

<div class="edit-container">

    <h1>Edit Book</h1>
    <p>ETHIOPIA BOOK STORE - Admin Control Panel</p>

    <?php
    if ($error != "") {
        echo '<p style="color:red;">';
        echo htmlspecialchars($error);
        echo '</p>';
    }
    ?>

    <form method="POST">
<label>Book Title *</label>
        <input type="text" name="title"
        value="<?php echo htmlspecialchars($book["title"]); ?>" required>

        <label>Author Name *</label>
        <input type="text" name="author"
        value="<?php echo htmlspecialchars($book["author"]); ?>" required>

        <label>Category</label>
        <input type="text" name="category"
        value="<?php echo htmlspecialchars($book["category"]); ?>">

        <label>Description</label>
        <textarea name="description" rows="4"><?php
        echo htmlspecialchars($book["description"]);
        ?></textarea>

        <label>Price (ETB) *</label>
        <input type="number" name="price" min="0" step="0.01"
        value="<?php echo htmlspecialchars($book["price"]); ?>" required>

        <label>Stock Quantity *</label>
        <input type="number" name="stock" min="0"
        value="<?php echo htmlspecialchars($book["stock"]); ?>" required>

        <label>Image Filename</label>
        <input type="text" name="image"
        value="<?php echo htmlspecialchars($book["image"]); ?>">

        <button type="submit">Update Book</button>

        <a href="books.php" class="cancel">Cancel</a>

    </form>

</div>

<?php include "../includes/footer.php"; ?>