<?php
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    setFlashMessage('danger', 'You do not have permission to access the admin dashboard.');
    redirect(getBaseUrl() . '/login.php');
}

$page_title = 'Admin Dashboard';
$total_books = countBooks();
$total_members = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'member'")->fetch_assoc()['count'];
$total_loans = $conn->query("SELECT COUNT(*) as count FROM book_loans WHERE return_date IS NULL")->fetch_assoc()['count'];
$overdue_loans = $conn->query("SELECT COUNT(*) as count FROM book_loans WHERE due_date < NOW() AND return_date IS NULL")->fetch_assoc()['count'];

// Get recent activities
$recent_activities = [];
$result = $conn->query(
    "(SELECT 'book_loan' as type, bl.borrowed_date as date, u.username, b.title, 'borrowed' as action 
      FROM book_loans bl 
      JOIN users u ON bl.user_id = u.id 
      JOIN books b ON bl.book_id = b.id 
      ORDER BY bl.borrowed_date DESC LIMIT 5)
    UNION ALL
    (SELECT 'book_return' as type, bl.return_date as date, u.username, b.title, 'returned' as action 
      FROM book_loans bl 
      JOIN users u ON bl.user_id = u.id 
      JOIN books b ON bl.book_id = b.id 
      WHERE bl.return_date IS NOT NULL
      ORDER BY bl.return_date DESC LIMIT 5)
    ORDER BY date DESC LIMIT 5"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recent_activities[] = $row;
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Admin Dashboard</h1>
        <div>
            <a href="books/add.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add New Book
            </a>
            <a href="members/add.php" class="btn btn-success">
                <i class="bi bi-person-plus"></i> Add Member
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Total Books</h5>
                            <h2 class="mb-0"><?php echo $total_books; ?></h2>
                        </div>
                        <i class="bi bi-book" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                    <a href="books/" class="text-white small mt-2 d-block">View All Books <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Total Members</h5>
                            <h2 class="mb-0"><?php echo $total_members; ?></h2>
                        </div>
                        <i class="bi bi-people" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                    <a href="members/" class="text-white small mt-2 d-block">View All Members <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card bg-warning text-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Active Loans</h5>
                            <h2 class="mb-0"><?php echo $total_loans; ?></h2>
                        </div>
                        <i class="bi bi-arrow-left-right" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                    <a href="loans/" class="text-dark small mt-2 d-block">View All Loans <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Overdue</h5>
                            <h2 class="mb-0"><?php echo $overdue_loans; ?></h2>
                        </div>
                        <i class="bi bi-exclamation-triangle" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                    <a href="loans/overdue.php" class="text-white small mt-2 d-block">View Overdue <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Recent Activities</h5>
                </div>
                <div class="card-body">
                    <?php if (count($recent_activities) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_activities as $activity): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">
                                            <?php 
                                                $action = $activity['action'] === 'borrowed' ? 'borrowed' : 'returned';
                                                $icon = $activity['action'] === 'borrowed' ? 'bi-arrow-down-circle text-primary' : 'bi-arrow-up-circle text-success';
                                            ?>
                                            <i class="bi <?php echo $icon; ?> me-2"></i>
                                            <strong><?php echo htmlspecialchars($activity['username']); ?></strong> 
                                            <?php echo $action; ?> 
                                            <strong><?php echo htmlspecialchars($activity['title']); ?></strong>
                                        </h6>
                                        <small class="text-muted">
                                            <?php echo date('M j, Y g:i A', strtotime($activity['date'])); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-3 text-end">
                            <a href="activities/" class="btn btn-sm btn-outline-primary">View All Activities</a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">No recent activities found.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Quick Actions -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Quick Actions</h5>
                </div>
                <div class="list-group list-group-flush">
                    <a href="books/add.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-plus-circle me-2"></i> Add New Book
                    </a>
                    <a href="members/add.php" class="list-group-item list-group-item-action">
                        <i class="bi bi-person-plus me-2"></i> Add New Member
                    </a>
                    <a href="books/" class="list-group-item list-group-item-action">
                        <i class="bi bi-book me-2"></i> Manage Books
                    </a>
                    <a href="members/" class="list-group-item list-group-item-action">
                        <i class="bi bi-people me-2"></i> Manage Members
                    </a>
                    <a href="loans/" class="list-group-item list-group-item-action">
                        <i class="bi bi-arrow-left-right me-2"></i> Manage Loans
                    </a>
                    <a href="reports/" class="list-group-item list-group-item-action">
                        <i class="bi bi-graph-up me-2"></i> Generate Reports
                    </a>
                </div>
            </div>
            
            <!-- System Status -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">System Status</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Storage</span>
                            <span>1.2 GB / 10 GB</span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar" role="progressbar" style="width: 12%;" aria-valuenow="12" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>PHP Version</span>
                            <span><?php echo phpversion(); ?></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span>MySQL Version</span>
                            <span><?php echo $conn->server_info; ?></span>
                        </div>
                    </div>
                    <div class="text-center">
                        <a href="settings/" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-gear me-1"></i> System Settings
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
