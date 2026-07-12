<?php
require_once __DIR__ . '/includes/functions.php';

// Check if book ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlashMessage('danger', 'Invalid book ID.');
    redirect(getBaseUrl() . '/books.php');
}

$book_id = (int)$_GET['id'];
$book = getBookById($book_id);

if (!$book) {
    setFlashMessage('danger', 'Book not found.');
    redirect(getBaseUrl() . '/books.php');
}

// Check if the book is available
$is_available = ($book['available_copies'] > 0);

// Get similar books (same category)
$similar_books = [];
if (!empty($book['category'])) {
    $stmt = $conn->prepare("SELECT id, title, author, cover_image FROM books WHERE category = ? AND id != ? AND available_copies > 0 LIMIT 4");
    $stmt->bind_param("si", $book['category'], $book_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $similar_books = $result->fetch_all(MYSQLI_ASSOC);
}

$page_title = $book['title'] . ' - ' . $book['author'];
?>

<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo getBaseUrl(); ?>">Home</a></li>
            <li class="breadcrumb-item"><a href="<?php echo getBaseUrl(); ?>/books.php">Books</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($book['title']); ?></li>
        </ol>
    </nav>

    <div class="row">
        <!-- Book Cover -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm">
                <?php if (!empty($book['cover_image']) && file_exists("uploads/books/" . $book['cover_image'])): ?>
                    <img src="<?php echo getBaseUrl(); ?>/uploads/books/<?php echo htmlspecialchars($book['cover_image']); ?>" 
                         class="card-img-top" alt="<?php echo htmlspecialchars($book['title']); ?>">
                <?php else: ?>
                    <div class="text-center py-5 bg-light">
                        <i class="bi bi-book" style="font-size: 5rem; color: #6c757d;"></i>
                    </div>
                <?php endif; ?>
                
                <div class="card-body text-center">
                    <?php if (isLoggedIn()): ?>
                        <?php if ($is_available): ?>
                            <form action="borrow.php" method="POST" class="mb-2">
                                <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                <button type="submit" class="btn btn-primary btn-lg w-100">
                                    <i class="bi bi-bookmark-plus"></i> Borrow This Book
                                </button>
                            </form>
                        <?php else: ?>
                            <form action="reserve.php" method="POST" class="mb-2">
                                <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                <button type="submit" class="btn btn-warning btn-lg w-100">
                                    <i class="bi bi-bookmark-plus"></i> Reserve This Book
                                </button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="<?php echo getBaseUrl(); ?>/login.php?redirect=<?php echo urlencode(getCurrentUrl()); ?>" 
                           class="btn btn-primary btn-lg w-100">
                            <i class="bi bi-box-arrow-in-right"></i> Login to Borrow
                        </a>
                    <?php endif; ?>
                    
                    <div class="mt-3">
                        <div class="d-flex justify-content-between text-muted small">
                            <span>Available Copies:</span>
                            <span><?php echo $book['available_copies']; ?> of <?php echo $book['total_copies']; ?></span>
                        </div>
                        <div class="d-flex justify-content-between text-muted small">
                            <span>Status:</span>
                            <span class="badge <?php echo $is_available ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo $is_available ? 'Available' : 'Out of Stock'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Book Details -->
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h1 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h1>
                    <h4 class="text-muted mb-4">by <?php echo htmlspecialchars($book['author']); ?></h4>
                    
                    <div class="mb-4">
                        <h5>Description</h5>
                        <p class="card-text">
                            <?php echo !empty($book['description']) ? nl2br(htmlspecialchars($book['description'])) : 'No description available.'; ?>
                        </p>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Book Details</h5>
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <strong>ISBN:</strong> 
                                    <span class="text-muted"><?php echo htmlspecialchars($book['isbn']); ?></span>
                                </li>
                                <?php if (!empty($book['publisher'])): ?>
                                    <li class="mb-2">
                                        <strong>Publisher:</strong> 
                                        <span class="text-muted"><?php echo htmlspecialchars($book['publisher']); ?></span>
                                    </li>
                                <?php endif; ?>
                                <?php if (!empty($book['publication_year'])): ?>
                                    <li class="mb-2">
                                        <strong>Publication Year:</strong> 
                                        <span class="text-muted"><?php echo htmlspecialchars($book['publication_year']); ?></span>
                                    </li>
                                <?php endif; ?>
                                <?php if (!empty($book['category'])): ?>
                                    <li class="mb-2">
                                        <strong>Category:</strong> 
                                        <span class="badge bg-info text-dark"><?php echo htmlspecialchars($book['category']); ?></span>
                                    </li>
                                <?php endif; ?>
                                <li class="mb-2">
                                    <strong>Added On:</strong> 
                                    <span class="text-muted"><?php echo date('M j, Y', strtotime($book['created_at'])); ?></span>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h5>Availability</h5>
                            <div class="alert <?php echo $is_available ? 'alert-success' : 'alert-warning'; ?>" role="alert">
                                <i class="bi <?php echo $is_available ? 'bi-check-circle' : 'bi-exclamation-triangle'; ?> me-2"></i>
                                <?php if ($is_available): ?>
                                    This book is available for borrowing.
                                <?php else: ?>
                                    This book is currently checked out. You can place a reservation.
                                <?php endif; ?>
                            </div>
                            
                            <?php if (isLoggedIn() && isAdmin()): ?>
                                <div class="mt-4">
                                    <h6>Admin Actions</h6>
                                    <div class="btn-group">
                                        <a href="<?php echo getBaseUrl(); ?>/admin/books/edit.php?id=<?php echo $book['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                onclick="if(confirm('Are you sure you want to delete this book?')) { window.location.href='<?php echo getBaseUrl(); ?>/admin/books/delete.php?id=<?php echo $book['id']; ?>' }">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Similar Books -->
            <?php if (!empty($similar_books)): ?>
                <div class="card shadow-sm mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">You May Also Like</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($similar_books as $similar): ?>
                                <div class="col-6 col-md-3">
                                    <div class="card h-100">
                                        <a href="<?php echo getBaseUrl(); ?>/book.php?id=<?php echo $similar['id']; ?>" class="text-decoration-none text-dark">
                                            <?php if (!empty($similar['cover_image']) && file_exists("uploads/books/" . $similar['cover_image'])): ?>
                                                <img src="<?php echo getBaseUrl(); ?>/uploads/books/<?php echo htmlspecialchars($similar['cover_image']); ?>" 
                                                     class="card-img-top" alt="<?php echo htmlspecialchars($similar['title']); ?>">
                                            <?php else: ?>
                                                <div class="text-center py-4 bg-light">
                                                    <i class="bi bi-book" style="font-size: 3rem; color: #6c757d;"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div class="card-body">
                                                <h6 class="card-title"><?php echo htmlspecialchars($similar['title']); ?></h6>
                                                <p class="card-text small text-muted"><?php echo htmlspecialchars($similar['author']); ?></p>
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
