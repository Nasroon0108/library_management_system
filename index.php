<?php
require_once __DIR__ . '/includes/functions.php';

// Ensure we have a proper base URL
$base_url = getBaseUrl();

// If we're not in the root directory, redirect to the correct URL
$current_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
$current_path = parse_url($current_url, PHP_URL_PATH);

// If the current path doesn't end with the base URL, redirect to the correct URL
if (rtrim($current_path, '/') !== rtrim(parse_url($base_url, PHP_URL_PATH), '/')) {
    header("Location: $base_url");
    exit();
}

$page_title = 'Welcome to Library Management System';
$books = getAllBooks(6); // Get 6 latest books for the home page
?>

<?php include 'includes/header.php'; ?>

<main>
    <div class="jumbotron bg-light p-5 mb-4">
        <div class="container">
            <h1 class="display-4">Welcome to Library Management System</h1>
            <p class="lead">A modern solution for managing your library resources efficiently.</p>
            <hr class="my-4">
            <p>Browse our collection, borrow books, and manage your account all in one place.</p>
            <a class="btn btn-primary btn-lg" href="/library-management-system/books.php" role="button">Browse Books</a>
            <?php if (!isLoggedIn()): ?>
                <a class="btn btn-outline-primary btn-lg ms-2" href="/library-management-system/register.php" role="button">Register Now</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="container">
        <h2 class="mb-4">Featured Books</h2>
        <div class="row">
            <?php if (count($books) > 0): ?>
                <?php foreach ($books as $book): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                                <h6 class="card-subtitle mb-2 text-muted"><?php echo htmlspecialchars($book['author']); ?></h6>
                                <p class="card-text">
                                    <strong>ISBN:</strong> <?php echo htmlspecialchars($book['isbn']); ?><br>
                                    <strong>Available:</strong> <?php echo $book['available_copies']; ?> of <?php echo $book['total_copies']; ?>
                                </p>
                                <a href="/library-management-system/book.php?id=<?php echo $book['id']; ?>" class="btn btn-sm btn-outline-primary">View Details</a>
                                <?php if (isLoggedIn() && $book['available_copies'] > 0): ?>
                                    <form action="/library-management-system/borrow.php" method="POST" class="d-inline">
                                        <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-primary ms-1">Borrow</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info">No books found in the library.</div>
                </div>
            <?php endif; ?>
        </div>

        <div class="row mt-5">
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="bi bi-book" style="font-size: 2rem; color: #0d6efd;"></i>
                        <h4 class="card-title mt-3">Extensive Collection</h4>
                        <p class="card-text">Access a wide range of books across various genres and subjects.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="bi bi-clock" style="font-size: 2rem; color: #0d6efd;"></i>
                        <h4 class="card-title mt-3">24/7 Access</h4>
                        <p class="card-text">Manage your account and access resources anytime, anywhere.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="bi bi-people" style="font-size: 2rem; color: #0d6efd;"></i>
                        <h4 class="card-title mt-3">Easy Management</h4>
                        <p class="card-text">Simple and intuitive interface for both users and administrators.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
