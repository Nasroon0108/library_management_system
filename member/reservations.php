<?php
require_once __DIR__ . '/../includes/functions.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    setFlashMessage('warning', 'Please login to view your reservations.');
    redirect(getBaseUrl() . '/login.php?redirect=' . urlencode(getCurrentUrl()));
}

$user_id = $_SESSION['user_id'];
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get user's reservations with pagination
$reservations = [];
$total_reservations = 0;

$sql = "SELECT SQL_CALC_FOUND_ROWS r.*, b.title, b.author, b.isbn, b.cover_image, 
        (SELECT COUNT(*) FROM book_loans WHERE book_id = r.book_id AND return_date IS NULL) as total_borrowed,
        b.total_copies,
        (SELECT MIN(return_date) FROM book_loans WHERE book_id = r.book_id AND return_date > NOW()) as next_available
        FROM reservations r
        JOIN books b ON r.book_id = b.id
        WHERE r.user_id = ? AND r.status = 'pending'
        ORDER BY r.reservation_date DESC
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $user_id, $per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $reservations[] = $row;
}

// Get total count
$total_reservations = $conn->query("SELECT FOUND_ROWS() as count")->fetch_assoc()['count'];
$total_pages = ceil($total_reservations / $per_page);

$page_title = 'My Reservations';
?>

<?php include '../includes/header.php'; ?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>My Reservations</h1>
        <a href="<?php echo getBaseUrl(); ?>/books.php" class="btn btn-primary">
            <i class="bi bi-search"></i> Find More Books
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Active Reservations (<?php echo $total_reservations; ?>)</h5>
                <?php if ($total_reservations > 0): ?>
                    <div class="text-muted small">
                        Showing <?php echo count($reservations); ?> of <?php echo $total_reservations; ?> reservations
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card-body">
            <?php if (empty($reservations)): ?>
                <div class="text-center py-5">
                    <div class="mb-3">
                        <i class="bi bi-bookmark" style="font-size: 4rem; color: #dee2e6;"></i>
                    </div>
                    <h5>No active reservations</h5>
                    <p class="text-muted">You don't have any active book reservations.</p>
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
                                <th>Reserved On</th>
                                <th>Position in Queue</th>
                                <th>Status</th>
                                <th>Estimated Availability</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservations as $reservation): 
                                $reservation_date = date('M j, Y', strtotime($reservation['reservation_date']));
                                $available_copies = $reservation['total_copies'] - $reservation['total_borrowed'];
                                $position = getReservationPosition($reservation['id']);
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php if (!empty($reservation['cover_image']) && file_exists("../uploads/books/" . $reservation['cover_image'])): ?>
                                                <img src="<?php echo getBaseUrl(); ?>/uploads/books/<?php echo htmlspecialchars($reservation['cover_image']); ?>" 
                                                     class="me-3" style="width: 40px; height: 60px; object-fit: cover;" 
                                                     alt="<?php echo htmlspecialchars($reservation['title']); ?>">
                                            <?php else: ?>
                                                <div class="bg-light d-flex align-items-center justify-content-center me-3" 
                                                     style="width: 40px; height: 60px;">
                                                    <i class="bi bi-book" style="font-size: 1.25rem; color: #6c757d;"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($reservation['title']); ?></h6>
                                                <div class="text-muted small">
                                                    <?php echo htmlspecialchars($reservation['author']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $reservation_date; ?></td>
                                    <td>
                                        <?php if ($available_copies > 0): ?>
                                            <span class="badge bg-success">
                                                <i class="bi bi-check-circle me-1"></i> Available Now
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                #<?php echo $position; ?> in queue
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($available_copies > 0): ?>
                                            <span class="badge bg-success">Ready for Pickup</span>
                                            <div class="text-success small">
                                                Available until <?php echo date('M j', strtotime('+3 days')); ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Waiting</span>
                                            <div class="text-muted small">
                                                <?php echo $available_copies * -1; ?> copies checked out
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($available_copies > 0): ?>
                                            <span class="text-success">Now Available</span>
                                        <?php elseif (!empty($reservation['next_available'])): ?>
                                            <?php 
                                                $next_available = new DateTime($reservation['next_available']);
                                                $today = new DateTime();
                                                $interval = $today->diff($next_available);
                                                $days = $interval->format('%a');
                                            ?>
                                            <div>~<?php echo $days; ?> days</div>
                                            <div class="text-muted small">
                                                Est. <?php echo date('M j', strtotime($reservation['next_available'])); ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">Not available</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?php echo getBaseUrl(); ?>/book.php?id=<?php echo $reservation['book_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" title="View Book">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if ($available_copies > 0): ?>
                                                <form action="borrow-book.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="book_id" value="<?php echo $reservation['book_id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-success" title="Borrow Now">
                                                        <i class="bi bi-bookmark-check"></i> Borrow
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                                    data-bs-toggle="modal" data-bs-target="#cancelModal<?php echo $reservation['id']; ?>"
                                                    title="Cancel Reservation">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </div>
                                        
                                        <!-- Cancel Reservation Modal -->
                                        <div class="modal fade" id="cancelModal<?php echo $reservation['id']; ?>" tabindex="-1" 
                                             aria-labelledby="cancelModalLabel" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="cancelModalLabel">Cancel Reservation</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p>Are you sure you want to cancel this reservation?</p>
                                                        <div class="alert alert-warning">
                                                            <i class="bi bi-exclamation-triangle me-2"></i>
                                                            This action cannot be undone.
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                        <form action="cancel-reservation.php" method="POST" class="d-inline">
                                                            <input type="hidden" name="reservation_id" value="<?php echo $reservation['id']; ?>">
                                                            <button type="submit" class="btn btn-danger">
                                                                <i class="bi bi-x-lg me-1"></i> Cancel Reservation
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
    
    <!-- Reservation History -->
    <div class="card shadow-sm mt-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Reservation History</h5>
        </div>
        <div class="card-body">
            <?php
            $history_sql = "SELECT r.*, b.title, b.author, b.isbn
                           FROM reservations r
                           JOIN books b ON r.book_id = b.id
                           WHERE r.user_id = ? AND r.status != 'pending'
                           ORDER BY r.updated_at DESC
                           LIMIT 5";
            
            $stmt = $conn->prepare($history_sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $history_result = $stmt->get_result();
            $history_reservations = [];
            
            while ($row = $history_result->fetch_assoc()) {
                $history_reservations[] = $row;
            }
            ?>
            
            <?php if (empty($history_reservations)): ?>
                <div class="text-center py-3 text-muted">
                    No reservation history found.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Reserved On</th>
                                <th>Status</th>
                                <th>Updated On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history_reservations as $reservation): 
                                $reservation_date = date('M j, Y', strtotime($reservation['reservation_date']));
                                $updated_date = date('M j, Y', strtotime($reservation['updated_at']));
                                $status_class = [
                                    'fulfilled' => 'success',
                                    'cancelled' => 'danger',
                                    'expired' => 'secondary'
                                ][$reservation['status']] ?? 'secondary';
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($reservation['title']); ?></h6>
                                                <div class="text-muted small">
                                                    <?php echo htmlspecialchars($reservation['author']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $reservation_date; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $status_class; ?>">
                                            <?php echo ucfirst($reservation['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $updated_date; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-end mt-3">
                    <a href="reservation-history.php" class="btn btn-sm btn-outline-primary">View Full History</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
