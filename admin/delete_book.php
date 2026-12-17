<?php
require_once "auth.php";
require_once "../db.php";

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: books.php");
    exit;
}

// Get book ID
$book_id = 0;

if (isset($_POST["book_id"])) {
    $book_id = (int)$_POST["book_id"];
}

// Validate book ID
if ($book_id <= 0) {
    header("Location: books.php?error=invalid");
    exit;
}

// Check whether the book exists
$check = $conn->prepare("SELECT id FROM books WHERE id = ?");
$check->bind_param("i", $book_id);
$check->execute();

$result = $check->get_result();
$book_exists = $result->num_rows > 0;

$check->close();

if ($book_exists == false) {
    header("Location: books.php?error=notfound");
    exit;
}

// Delete book
$stmt = $conn->prepare("DELETE FROM books WHERE id = ?");

if ($stmt) {

    $stmt->bind_param("i", $book_id);

    if ($stmt->execute()) {
        $stmt->close();
        header("Location: books.php?deleted=1");
        exit;
    }

    $stmt->close();
    header("Location: books.php?error=deletefailed");
    exit;

} else {
    header("Location: books.php?error=database");
    exit;
}