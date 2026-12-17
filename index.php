<?php
require_once "db.php";

$booksResult = $conn->query(
    "SELECT id, title, author, category, price, image
     FROM books
     ORDER BY id DESC
     LIMIT 4"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ETHIOPIA BOOK STORE</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php include "includes/header.php"; ?>

<section class="hero">
    <div class="container hero-content">
        <div class="hero-text">
            <span class="hero-label">YOUR WORLD OF BOOKS</span>
            <h1>Discover Your Next Favorite Book</h1>
            <p>
                Explore inspiring stories, grow your knowledge,
                and find books that make a difference.
            </p>
            <a href="books.php" class="btn">Explore Books</a>
        </div>

        <div class="hero-image">
            <img src="assets/images/books/atomic_habits.jpg"
                 alt="Featured book">
        </div>
    </div>
</section>

<section class="categories-section">
    <div class="container">
        <div class="section-heading">
            <span>EXPLORE</span>
            <h2>Browse by Category</h2>
        </div>

        <div class="category-grid">
            <a href="books.php?category=Personal%20Development"
               class="category-card">
                <span>📚</span>
                <h3>Personal Development</h3>
            </a>

            <a href="books.php?category=Business"
               class="category-card">
                <span>💼</span>
                <h3>Business</h3>
            </a>

            <a href="books.php?category=Fiction"
               class="category-card">
                <span>📖</span>
                <h3>Fiction</h3>
            </a>

            <a href="books.php?category=Success"
               class="category-card">
                <span>⭐</span>
                <h3>Success</h3>
            </a>
        </div>
    </div>
</section>

<section class="featured-section">
    <div class="container">
        <div class="section-heading">
            <span>OUR COLLECTION</span>
            <h2>Featured Books</h2>
            <p>Find your next great read from our collection.</p>
        </div>

        <div class="featured-grid">
            <?php if ($booksResult && $booksResult->num_rows > 0): ?>
                <?php while ($book = $booksResult->fetch_assoc()): ?>
                    <div class="featured-book">
                        <div class="featured-book-image">
                            <?php if (!empty($book["image"])): ?>
                                <img
                                    src="assets/images/books/<?php echo htmlspecialchars(basename($book["image"])); ?>"
                                    alt="<?php echo htmlspecialchars($book["title"]); ?>">
                            <?php else: ?>
                                <div class="no-book-image">Book Cover</div>
                            <?php endif; ?>
                        </div>

                        <div class="featured-book-info">
                            <span class="book-category">
                                <?php echo htmlspecialchars($book["category"] ?? "General"); ?>
                            </span>

                            <h3><?php echo htmlspecialchars($book["title"]); ?></h3>

                            <p>
                                By <?php echo htmlspecialchars($book["author"]); ?>
                            </p>

                            <div class="featured-book-bottom">
                                <strong>
                                    <?php echo number_format((float)$book["price"], 2); ?> ETB
                                </strong>
                                 <a href="books.php" class="small-btn">View Book</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No books are available at the moment.</p>
            <?php endif; ?>
        </div>

        <div class="view-all">
            <a href="books.php" class="btn">View All Books</a>
        </div>
    </div>
</section>

<section class="why-section">
    <div class="container">
        <div class="section-heading">
            <span>WHY CHOOSE US</span>
            <h2>A Better Way to Discover Books</h2>
        </div>

        <div class="why-grid">
            <div class="why-card">
                <span>📚</span>
                <h3>Great Collection</h3>
                <p>Discover books across different categories and interests.</p>
            </div>

            <div class="why-card">
                <span>🚚</span>
                <h3>Convenient Delivery</h3>
                <p>Order your favorite books and receive them at your address.</p>
            </div>

            <div class="why-card">
                <span>💳</span>
                <h3>Easy Ordering</h3>
                <p>Enjoy a simple and convenient book ordering experience.</p>
            </div>
        </div>
    </div>
</section>

<?php include "includes/footer.php"; ?>

<script src="assets/js/script.js"></script>
</body>
</html>