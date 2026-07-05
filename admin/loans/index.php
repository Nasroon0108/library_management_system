<?php
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    setFlashMessage('danger', 'You do not have permission to access this page.');
    redirect(getBaseUrl() . '/login.php');
}

$page_title = 'Manage Loans';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? $_GET['status'] : 'active'; // active, overdue, returned
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Build the query
$query = "SELECT bl.*, b.title as book_title, b.isbn, u.username, u.email, u.username as member_name 
          FROM book_loans bl 
          JOIN books b ON bl.book_id = b.id 
          JOIN users u ON bl.user_id = u.id 
          WHERE 1=1";

$where = [];
$params = [];
$types = '';

// Filter by status
if ($status === 'active') {
    $where[] = "bl.return_date IS NULL";
} elseif ($status === 'overdue') {
    $where[] = "bl.return_date IS NULL AND bl.due_date < CURDATE()";
} elseif ($status === 'returned') {
    $where[] = "bl.return_date IS NOT NULL";
}

// Add search condition
if (!empty($search)) {
    $where[] = "(b.title LIKE ? OR b.isbn = ? OR u.username LIKE ? OR u.name LIKE ? OR u.email = ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search, $search_term, $search_term, $search]);
    $types .= 'sssss';
}

// Add WHERE conditions to the query
if (!empty($where)) {
    $query .= " AND " . implode(' AND ', $where);
}

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM (" . str_replace("SELECT bl.*, b.title as book_title, b.isbn, u.username, u.email, u.name as member_name", "SELECT COUNT(*)", $query) . ") as count_table";
$stmt = $conn->prepare($count_sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$total_loans = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_loans / $per_page);

// Add sorting and pagination to the query
$query .= " ORDER BY bl.borrowed_date DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);

if (!empty($params)) {
    $types .= 'ii';
    $params = array_merge($params, [$per_page, $offset]);
    $stmt->bind_param($types, ...$params);
} else {
    $stmt->bind_param('ii', $per_page, $offset);
}

$stmt->execute();
$loans = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo getBaseUrl(); ?>/admin/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Manage Loans</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Manage Loans</h1>
        <a href="issue.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Issue Book
        </a>
    </div>

    <!-- Status Tabs -->
    <ul class="nav nav-tabs mb-4" id="loanTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?php echo $status === 'active' ? 'active' : ''; ?>" 
                    id="active-tab" 
                    data-bs-toggle="tab" 
                    data-bs-target="#active" 
                    type="button" 
                    role="tab" 
                    aria-controls="active" 
                    aria-selected="<?php echo $status === 'active' ? 'true' : 'false'; ?>">
                Active Loans
                <span class="badge bg-primary ms-1"><?php 
                    $count = $conn->query("SELECT COUNT(*) as count FROM book_loans WHERE return_date IS NULL")->fetch_assoc()['count'];
                    echo $count;
                ?></span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?php echo $status === 'overdue' ? 'active' : ''; ?>" 
                    id="overdue-tab" 
                    data-bs-toggle="tab" 
                    data-bs-target="#overdue" 
                    type="button" 
                    role="tab" 
                    aria-controls="overdue" 
                    aria-selected="<?php echo $status === 'overdue' ? 'true' : 'false'; ?>">
                Overdue
                <span class="badge bg-danger ms-1"><?php 
                    $count = $conn->query("SELECT COUNT(*) as count FROM book_loans WHERE return_date IS NULL AND due_date < CURDATE()")->fetch_assoc()['count'];
                    echo $count;
                ?></span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?php echo $status === 'returned' ? 'active' : ''; ?>" 
                    id="returned-tab" 
                    data-bs-toggle="tab" 
                    data-bs-target="#returned" 
                    type="button" 
                    role="tab" 
                    aria-controls="returned" 
                    aria-selected="<?php echo $status === 'returned' ? 'true' : 'false'; ?>">
                Returned
            </button>
        </li>
    </ul>

    <!-- Search and Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="status" value="<?php echo $status; ?>">
                <div class="col-md-8">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Search by book title, ISBN, or member name" 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-outline-secondary" type="submit">
                            <i class="bi bi-search"></i> Search
                        </button>
                    </div>
                </div>
                <div class="col-md-4">
                    <a href="?status=<?php echo $status; ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Loans Table -->
    <div class="card">
        <div class="card-body">
            <?php if (empty($loans)): ?>
                <div class="text-center py-5">
                    <div class="mb-3">
                        <i class="bi bi-journal-text text-muted" style="font-size: 3rem;"></i>
                    </div>
                    <h5>No <?php echo $status; ?> loans found</h5>
                    <p class="text-muted">
                        <?php echo !empty($search) ? 'Try a different search term.' : 'There are no ' . $status . ' loans at the moment.'; ?>
                    </p>
                    <?php if (empty($search) && $status === 'active'): ?>
                        <a href="issue.php" class="btn btn-primary mt-2">
                            <i class="bi bi-plus-circle"></i> Issue a Book
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Book</th>
                                <th>Borrower</th>
                                <th>Borrowed Date</th>
                                <th>Due Date</th>
                                <?php if ($status === 'returned'): ?>
                                    <th>Returned Date</th>
                                <?php endif; ?>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loans as $loan): ?>
                                <tr class="<?php echo $loan['return_date'] === null && strtotime($loan['due_date']) < time() ? 'table-danger' : ''; ?>">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($loan['book_title']); ?></h6>
                                                <div class="text-muted small">ISBN: <?php echo htmlspecialchars($loan['isbn']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($loan['member_name']); ?></h6>
                                                <div class="text-muted small">@<?php echo htmlspecialchars($loan['username']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($loan['borrowed_date'])); ?></td>
                                    <td>
                                        <?php 
                                            $due_date = strtotime($loan['due_date']);
                                            $today = strtotime('today');
                                            $is_overdue = $loan['return_date'] === null && $due_date < $today;
                                        ?>
                                        <span class="<?php echo $is_overdue ? 'text-danger fw-bold' : ''; ?>">
                                            <?php echo date('M j, Y', $due_date); ?>
                                            <?php if ($is_overdue): ?>
                                                <br><small class="badge bg-danger">Overdue by <?php echo floor(($today - $due_date) / (60 * 60 * 24)); ?> days</small>
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                    <?php if ($status === 'returned'): ?>
                                        <td><?php echo !empty($loan['return_date']) ? date('M j, Y', strtotime($loan['return_date'])) : '-'; ?></td>
                                    <?php endif; ?>
                                    <td>
                                        <?php if ($loan['return_date'] !== null): ?>
                                            <span class="badge bg-success">Returned</span>
                                        <?php elseif ($is_overdue): ?>
                                            <span class="badge bg-danger">Overdue</span>
                                        <?php else: ?>
                                            <span class="badge bg-primary">Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="view.php?id=<?php echo $loan['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               title="View">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if ($loan['return_date'] === null): ?>
                                                <a href="return.php?loan_id=<?php echo $loan['id']; ?>" 
                                                   class="btn btn-sm btn-outline-success" 
                                                   title="Return Book">
                                                    <i class="bi bi-arrow-return-left"></i>
                                                </a>
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-warning extend-loan" 
                                                        data-loan-id="<?php echo $loan['id']; ?>"
                                                        title="Extend Loan">
                                                    <i class="bi bi-calendar-plus"></i>
                                                </button>
                                            <?php endif; ?>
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
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo $status; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                        &laquo; Previous
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo $status; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                        Next &raquo;
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Extend Loan Modal -->
<div class="modal fade" id="extendLoanModal" tabindex="-1" aria-labelledby="extendLoanModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="extendLoanModalLabel">Extend Loan Period</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="extendLoanForm" method="POST" action="extend.php">
                <div class="modal-body">
                    <input type="hidden" name="loan_id" id="extendLoanId">
                    <div class="mb-3">
                        <label for="new_due_date" class="form-label">New Due Date</label>
                        <input type="date" class="form-control" id="new_due_date" name="new_due_date" required
                               min="<?php echo date('Y-m-d'); ?>">
                        <div class="form-text">Maximum extension period is 30 days from today.</div>
                    </div>
                    <div class="mb-3">
                        <label for="reason" class="form-label">Reason for Extension</label>
                        <textarea class="form-control" id="reason" name="reason" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-calendar-plus"></i> Extend Loan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Handle extend loan button click
document.querySelectorAll('.extend-loan').forEach(button => {
    button.addEventListener('click', function() {
        const loanId = this.getAttribute('data-loan-id');
        document.getElementById('extendLoanId').value = loanId;
        
        // Set minimum date to tomorrow
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        document.getElementById('new_due_date').min = tomorrow.toISOString().split('T')[0];
        
        // Set maximum date to 30 days from now
        const maxDate = new Date();
        maxDate.setDate(maxDate.getDate() + 30);
        document.getElementById('new_due_date').max = maxDate.toISOString().split('T')[0];
        
        // Show the modal
        const modal = new bootstrap.Modal(document.getElementById('extendLoanModal'));
        modal.show();
    });
});

// Initialize tooltips
var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
});
</script>

<?php include '../../includes/footer.php'; ?>
