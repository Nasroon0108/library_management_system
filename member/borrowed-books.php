<?php
require_once __DIR__ . '/../includes/functions.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    setFlashMessage('warning', 'Please login to view your borrowed books.');
    redirect(getBaseUrl() . '/login.php?redirect=' . urlencode(getCurrentUrl()));
}

$user_id = $_SESSION['user_id'];
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get borrowed books with pagination
$borrowed_books = [];
$total_books = 0;

$sql = "SELECT SQL_CALC_FOUND_ROWS bl.*, b.title, b.author, b.isbn, b.cover_image, 
        DATEDIFF(bl.due_date, CURDATE()) as days_remaining
        FROM book_loans bl
        JOIN books b ON bl.book_id = b.id
        WHERE bl.user_id = ? AND bl.return_date IS NULL
        ORDER BY bl.due_date ASC
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $user_id, $per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $borrowed_books[] = $row;
}

// Get total count
$total_books = $conn->query("SELECT FOUND_ROWS() as count")->fetch_assoc()['count'];
$total_pages = ceil($total_books / $per_page);

// Check for overdue books
$overdue_books = [];
$overdue_sql = "SELECT b.title, b.author, bl.due_date, 
               DATEDIFF(CURDATE(), bl.due_date) as days_overdue
               FROM book_loans bl
               JOIN books b ON bl.book_id = b.id
               WHERE bl.user_id = ? AND bl.return_date IS NULL 
               AND bl.due_date < CURDATE()
               ORDER BY bl.due_date ASC";

$stmt = $conn->prepare($overdue_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$overdue_result = $stmt->get_result();

while ($row = $overdue_result->fetch_assoc()) {
    $overdue_books[] = $row;
}

$page_title = 'My Borrowed Books';
?>

<?php include '../includes/header.php'; ?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>My Borrowed Books</h1>
        <a href="<?php echo getBaseUrl(); ?>/books.php" class="btn btn-primary">
            <i class="bi bi-search"></i> Find More Books
        </a>
    </div>

    <!-- Overdue Books Alert -->
    <?php if (!empty($overdue_books)): ?>
        <div class="alert alert-danger mb-4">
            <h5><i class="bi bi-exclamation-triangle-fill me-2"></i> Overdue Books</h5>
            <p class="mb-1">You have <?php echo count($overdue_books); ?> overdue book(s). Please return them as soon as possible to avoid penalties.</p>
            <ul class="mb-0">
                <?php foreach ($overdue_books as $book): ?>
                    <li>
                        <strong><?php echo htmlspecialchars($book['title']); ?></strong> by <?php echo htmlspecialchars($book['author']); ?> 
                        - <span class="fw-bold"><?php echo $book['days_overdue']; ?> day(s) overdue</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Currently Borrowed (<?php echo $total_books; ?>)</h5>
                <?php if ($total_books > 0): ?>
                    <div class="text-muted small">
                        Showing <?php echo count($borrowed_books); ?> of <?php echo $total_books; ?> books
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card-body">
            <?php if (empty($borrowed_books)): ?>
                <div class="text-center py-5">
                    <div class="mb-3">
                        <i class="bi bi-book" style="font-size: 4rem; color: #dee2e6;"></i>
                    </div>
                    <h5>No books borrowed yet</h5>
                    <p class="text-muted">You haven't borrowed any books yet. Browse our collection to find something interesting!</p>
                    <a href="<?php echo getBaseUrl(); ?>/books.php" class="btn btn-primary mt-3">
                        <i class="bi bi-search me-2"></i> Browse Books
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Borrowed Date</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($borrowed_books as $book): 
                                $is_overdue = strtotime($book['due_date']) < time();
                                $due_date = date('M j, Y', strtotime($book['due_date']));
                                $borrowed_date = date('M j, Y', strtotime($book['borrowed_date']));
                                $days_remaining = $book['days_remaining'];
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php if (!empty($book['cover_image']) && file_exists("../uploads/books/" . $book['cover_image'])): ?>
                                                <img src="<?php echo getBaseUrl(); ?>/uploads/books/<?php echo htmlspecialchars($book['cover_image']); ?>" 
                                                     class="me-3" style="width: 40px; height: 60px; object-fit: cover;" 
                                                     alt="<?php echo htmlspecialchars($book['title']); ?>">
                                            <?php else: ?>
                                                <div class="bg-light d-flex align-items-center justify-content-center me-3" 
                                                     style="width: 40px; height: 60px;">
                                                    <i class="bi bi-book" style="font-size: 1.25rem; color: #6c757d;"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($book['title']); ?></h6>
                                                <div class="text-muted small">
                                                    <?php echo htmlspecialchars($book['author']); ?>
                                                </div>
                                                <div class="text-muted small">
                                                    ISBN: <?php echo htmlspecialchars($book['isbn']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $borrowed_date; ?></td>
                                    <td>
                                        <?php if ($is_overdue): ?>
                                            <span class="text-danger"><?php echo $due_date; ?></span>
                                        <?php else: ?>
                                            <?php echo $due_date; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($is_overdue): ?>
                                            <span class="badge bg-danger">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i> Overdue
                                            </span>
                                            <div class="text-danger small mt-1">
                                                <?php echo abs($days_remaining); ?> day(s) late
                                            </div>
                                        <?php elseif ($days_remaining <= 3): ?>
                                            <span class="badge bg-warning text-dark">
                                                <i class="bi bi-clock-history me-1"></i> Due Soon
                                            </span>
                                            <div class="text-warning small mt-1">
                                                Due in <?php echo $days_remaining; ?> day(s)
                                            </div>
                                        <?php else: ?>
                                            <span class="badge bg-success">
                                                <i class="bi bi-check-circle me-1"></i> On Time
                                            </span>
                                            <div class="text-muted small mt-1">
                                                <?php echo $days_remaining; ?> day(s) remaining
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?php echo getBaseUrl(); ?>/book.php?id=<?php echo $book['book_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" title="View Book">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" 
                                                    data-bs-toggle="modal" data-bs-target="#returnModal<?php echo $book['id']; ?>"
                                                    title="Return Book">
                                                <i class="bi bi-arrow-return-left"></i>
                                            </button>
                                            <?php if ($is_overdue): ?>
                                                <a href="#" class="btn btn-sm btn-outline-danger" title="Pay Fine">
                                                    <i class="bi bi-credit-card"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Return Book Modal -->
                                        <div class="modal fade" id="returnModal<?php echo $book['id']; ?>" tabindex="-1" 
                                             aria-labelledby="returnModalLabel" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="returnModalLabel">Return Book</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p>Are you sure you want to return this book?</p>
                                                        <div class="alert alert-info">
                                                            <i class="bi bi-info-circle me-2"></i>
                                                            <?php if ($is_overdue): ?>
                                                                This book is overdue. You may need to pay a fine.
                                                            <?php else: ?>
                                                                Please return the book in good condition.
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <form action="return-book.php" method="POST" class="d-inline">
                                                            <input type="hidden" name="loan_id" value="<?php echo $book['id']; ?>">
                                                            <button type="submit" class="btn btn-primary">
                                                                <i class="bi bi-check-lg me-1"></i> Confirm Return
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                            </li>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Borrowing History -->
    <div class="card shadow-sm mt-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Borrowing History</h5>
        </div>
        <div class="card-body">
            <?php
            $history_sql = "SELECT bl.*, b.title, b.author, b.isbn
                           FROM book_loans bl
                           JOIN books b ON bl.book_id = b.id
                           WHERE bl.user_id = ? AND bl.return_date IS NOT NULL
                           ORDER BY bl.return_date DESC
                           LIMIT 5";
            
            $stmt = $conn->prepare($history_sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $history_result = $stmt->get_result();
            $history_books = [];
            
            while ($row = $history_result->fetch_assoc()) {
                $history_books[] = $row;
            }
            ?>
            
            <?php if (empty($history_books)): ?>
                <div class="text-center py-3 text-muted">
                    No borrowing history found.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Borrowed Date</th>
                                <th>Returned Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history_books as $book): 
                                $returned_date = date('M j, Y', strtotime($book['return_date']));
                                $borrowed_date = date('M j, Y', strtotime($book['borrowed_date']));
                                $is_late = strtotime($book['return_date']) > strtotime($book['due_date']);
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($book['title']); ?></h6>
                                                <div class="text-muted small">
                                                    <?php echo htmlspecialchars($book['author']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $borrowed_date; ?></td>
                                    <td><?php echo $returned_date; ?></td>
                                    <td>
                                        <?php if ($is_late): ?>
                                            <span class="badge bg-danger">Returned Late</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Returned On Time</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-end mt-3">
                    <a href="history.php" class="btn btn-sm btn-outline-primary">View Full History</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
