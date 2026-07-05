<?php
require_once __DIR__ . '/includes/functions.php';

// Handle search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Get books with pagination and search
$books = getAllBooks($per_page, $offset, $search);
$total_books = countBooks($search);
$total_pages = ceil($total_books / $per_page);

$page_title = 'Browse Books';
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Browse Books</h1>
        <?php if (isLoggedIn() && isAdmin()): ?>
            <a href="/library-management-system/admin/books/add.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add New Book
            </a>
        <?php endif; ?>
    </div>

    <!-- Search Form -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-10">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Search by title, author, or ISBN..." value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-outline-secondary" type="submit">
                            <i class="bi bi-search"></i> Search
                        </button>
                    </div>
                </div>
                <div class="col-md-2">
                    <a href="books.php" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Books Grid -->
    <?php if (count($books) > 0): ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($books as $book): ?>
                <div class="col">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                            <h6 class="card-subtitle mb-2 text-muted"><?php echo htmlspecialchars($book['author']); ?></h6>
                            <p class="card-text">
                                <strong>ISBN:</strong> <?php echo htmlspecialchars($book['isbn']); ?><br>
                                <strong>Publisher:</strong> <?php echo $book['publisher'] ? htmlspecialchars($book['publisher']) : 'N/A'; ?><br>
                                <strong>Year:</strong> <?php echo $book['publication_year'] ?: 'N/A'; ?><br>
                                <strong>Available:</strong> 
                                <span class="badge <?php echo $book['available_copies'] > 0 ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo $book['available_copies']; ?> of <?php echo $book['total_copies']; ?> available
                                </span>
                            </p>
                        </div>
                        <div class="card-footer bg-transparent">
                            <div class="d-flex justify-content-between align-items-center">
                                <a href="book.php?id=<?php echo $book['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    View Details
                                </a>
                                <?php if (isLoggedIn()): ?>
                                    <?php if ($book['available_copies'] > 0): ?>
                                        <form action="borrow.php" method="POST" class="d-inline">
                                            <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-primary">
                                                <i class="bi bi-bookmark-plus"></i> Borrow
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form action="reserve.php" method="POST" class="d-inline">
                                            <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-warning">
                                                <i class="bi bi-bookmark-plus"></i> Reserve
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a href="login.php?redirect=<?php echo urlencode('/library-management-system/book.php?id=' . $book['id']); ?>" 
                                       class="btn btn-sm btn-primary">
                                        Login to Borrow
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">Previous</a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
        
    <?php else: ?>
        <div class="alert alert-info">
            No books found. 
            <?php if ($search): ?>
                Try a different search term or <a href="books.php">browse all books</a>.
            <?php else: ?>
                No books are currently available in the library.
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
