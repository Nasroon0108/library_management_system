<?php
require_once __DIR__ . '/../includes/functions.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    redirect('/library-management-system/login.php');
}

// Get user's borrowed books
$borrowed_books = getUserBorrowedBooks($_SESSION['user_id']);

// Get user's reservations
$reservations = getUserReservations($_SESSION['user_id']);

$page_title = 'Member Dashboard';
?>

<?php include '../includes/header.php'; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="h5 mb-0">My Borrowed Books</h3>
                <a href="/library-management-system/books.php" class="btn btn-sm btn-outline-primary">Browse More Books</a>
            </div>
            <div class="card-body">
                <?php if (count($borrowed_books) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Author</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($borrowed_books as $book): ?>
                                    <tr>
                                        <td>
                                            <a href="/library-management-system/book.php?id=<?php echo $book['book_id']; ?>">
                                                <?php echo htmlspecialchars($book['title']); ?>
                                            </a>
                                        </td>
                                        <td><?php echo htmlspecialchars($book['author']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($book['due_date'])); ?></td>
                                        <td>
                                            <?php 
                                            $due_date = strtotime($book['due_date']);
                                            $today = strtotime('today');
                                            $days_left = floor(($due_date - $today) / (60 * 60 * 24));
                                            
                                            if ($days_left < 0) {
                                                echo '<span class="badge bg-danger">Overdue by ' . abs($days_left) . ' days</span>';
                                            } elseif ($days_left == 0) {
                                                echo '<span class="badge bg-warning">Due today</span>';
                                            } elseif ($days_left <= 3) {
                                                echo '<span class="badge bg-warning">Due in ' . $days_left . ' days</span>';
                                            } else {
                                                echo '<span class="badge bg-success">On time</span>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <form action="/library-management-system/return-book.php" method="POST" class="d-inline">
                                                <input type="hidden" name="loan_id" value="<?php echo $book['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-primary" 
                                                        onclick="return confirm('Are you sure you want to return this book?');">
                                                    Return
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        You haven't borrowed any books yet. <a href="/library-management-system/books.php">Browse our collection</a> to find something interesting!
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h3 class="h5 mb-0">My Reservations</h3>
            </div>
            <div class="card-body">
                <?php if (count($reservations) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Author</th>
                                    <th>Reserved On</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservations as $reservation): ?>
                                    <tr>
                                        <td>
                                            <a href="/library-management-system/book.php?id=<?php echo $reservation['book_id']; ?>">
                                                <?php echo htmlspecialchars($reservation['title']); ?>
                                            </a>
                                        </td>
                                        <td><?php echo htmlspecialchars($reservation['author']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($reservation['reservation_date'])); ?></td>
                                        <td>
                                            <?php 
                                            $status_class = [
                                                'pending' => 'bg-warning',
                                                'fulfilled' => 'bg-success',
                                                'cancelled' => 'bg-secondary'
                                            ][$reservation['status']] ?? 'bg-secondary';
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst($reservation['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($reservation['status'] === 'pending'): ?>
                                                <form action="/library-management-system/cancel-reservation.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="reservation_id" value="<?php echo $reservation['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                            onclick="return confirm('Are you sure you want to cancel this reservation?');">
                                                        Cancel
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        You don't have any active reservations. <a href="/library-management-system/books.php">Browse our collection</a> to reserve a book!
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="h5 mb-0">My Profile</h3>
            </div>
            <div class="card-body text-center">
                <div class="mb-3">
                    <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 100px; height: 100px;">
                        <i class="bi bi-person" style="font-size: 3rem; color: #6c757d;"></i>
                    </div>
                </div>
                <h4 class="h5"><?php echo htmlspecialchars($_SESSION['full_name']); ?></h4>
                <p class="text-muted mb-3">@<?php echo htmlspecialchars($_SESSION['username']); ?></p>
                
                <div class="d-grid gap-2">
                    <a href="/library-management-system/profile.php" class="btn btn-outline-primary">
                        <i class="bi bi-pencil-square me-1"></i> Edit Profile
                    </a>
                    <a href="/library-management-system/change-password.php" class="btn btn-outline-secondary">
                        <i class="bi bi-key me-1"></i> Change Password
                    </a>
                </div>
            </div>
            <div class="card-footer bg-transparent">
                <div class="row text-center">
                    <div class="col-6 border-end">
                        <div class="h4 mb-0"><?php echo count($borrowed_books); ?></div>
                        <small class="text-muted">Books Borrowed</small>
                    </div>
                    <div class="col-6">
                        <div class="h4 mb-0"><?php echo count($reservations); ?></div>
                        <small class="text-muted">Active Reservations</small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="h5 mb-0">Quick Actions</h3>
            </div>
            <div class="list-group list-group-flush">
                <a href="/library-management-system/books.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-book me-2"></i> Browse Books
                </a>
                <a href="/library-management-system/borrow-history.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-clock-history me-2"></i> Borrowing History
                </a>
                <a href="/library-management-system/fines.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-credit-card me-2"></i> My Fines
                </a>
                <a href="/library-management-system/notifications.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-bell me-2"></i> Notifications
                    <span class="badge bg-primary rounded-pill ms-2">0</span>
                </a>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3 class="h5 mb-0">Library Hours</h3>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>Monday - Friday</span>
                        <span>9:00 AM - 8:00 PM</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>Saturday</span>
                        <span>10:00 AM - 6:00 PM</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>Sunday</span>
                        <span>Closed</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
