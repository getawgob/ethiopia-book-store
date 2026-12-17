<?php
require_once "auth.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

require_once "../db.php";

$sql = "SELECT * FROM books ORDER BY id DESC";
$result = $conn->query($sql);

include "../includes/header.php";
?>

<section class="container">

    <h1>Books Management</h1>

    <p>Manage all books in ETHIOPIA BOOK STORE.</p>

    <a href="add_book.php" class="cart-btn">
        + Add New Book
    </a>

    <br><br>

    <?php if (isset($_GET["added"])): ?>
        <p style="color:green;">
            Book added successfully!
        </p>
    <?php endif; ?>

    <?php if (isset($_GET["updated"])): ?>
        <p style="color:green;">
            Book updated successfully!
        </p>
    <?php endif; ?>

    <?php if (isset($_GET["deleted"])): ?>
        <p style="color:green;">
            Book deleted successfully!
        </p>
    <?php endif; ?>

    <table border="1" cellpadding="10" cellspacing="0" width="100%">

        <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Author</th>
            <th>Category</th>
            <th>Price (ETB)</th>
            <th>Stock</th>
            <th>Actions</th>
        </tr>

        <?php if ($result && $result->num_rows > 0): ?>
            <?php $displayNumber = 0; ?>

<?php while ($book = $result->fetch_assoc()): ?>

    <?php $displayNumber++; ?>

    <tr>
        <td>
            <?php echo $displayNumber; ?>
        </td>
                    <td>
                        <?php echo htmlspecialchars($book["title"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($book["author"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($book["category"] ?? ""); ?>
                    </td>

                    <td>
                        <?php echo number_format((float)$book["price"], 2); ?>
                    </td>

                    <td>
                        <?php echo (int)$book["stock"]; ?>
                    </td>

                    <td>

                        <a href="edit_book.php?id=<?php echo (int)$book["id"]; ?>">
                            Edit
                        </a>

                        |

                        <form
                            action="delete_book.php"
                            method="POST"
                            style="display:inline;"
                            onsubmit="return confirm('Are you sure you want to delete this book?');"
                        >

                            <input
                                type="hidden"
                                name="book_id"
                                value="<?php echo (int)$book["id"]; ?>"
                            >

                            <button
                                type="submit"
                                style="color:red; cursor:pointer;"
                            >
                                Delete
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="7">No books found.</td>
            </tr>

        <?php endif; ?>

    </table>

    <br>

    <a href="index.php" class="cart-btn">
        Back to Dashboard
    </a>

</section>

<?php include "../includes/footer.php"; ?>