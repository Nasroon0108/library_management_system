<?php
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    setFlashMessage('danger', 'You do not have permission to access this page.');
    redirect(getBaseUrl() . '/login.php');
}

$page_title = 'Overdue Loans';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Build the query for overdue loans
$query = "SELECT bl.*, b.title as book_title, b.isbn, u.username, u.email, u.username as member_name 
          FROM book_loans bl 
          JOIN books b ON bl.book_id = b.id 
          JOIN users u ON bl.user_id = u.id 
          WHERE bl.return_date IS NULL 
          AND bl.due_date < CURDATE()";

$params = [];
$types = '';

// Add search condition
if (!empty($search)) {
    $query .= " AND (b.title LIKE ? OR b.isbn = ? OR u.username LIKE ? OR u.email = ?)";
    $search_term = "%$search%";
    $params = [$search_term, $search, $search_term, $search];
    $types = 'ssss';
}

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM (" . str_replace("SELECT bl.*, b.title as book_title, b.isbn, u.username, u.email, u.username as member_name", "SELECT COUNT(*)", $query) . ") as count_table";
$stmt = $conn->prepare($count_sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$total_loans = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_loans / $per_page);

// Add sorting and pagination to the query
$query .= " ORDER BY bl.due_date ASC LIMIT ? OFFSET ?";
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
            <li class="breadcrumb-item"><a href="<?php echo getBaseUrl(); ?>/admin/loans/">Loans</a></li>
            <li class="breadcrumb-item active" aria-current="page">Overdue Loans</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Overdue Loans</h1>
        <div>
            <a href="<?php echo getBaseUrl(); ?>/admin/loans/" class="btn btn-outline-secondary me-2">
                <i class="bi bi-arrow-left"></i> Back to All Loans
            </a>
            <button class="btn btn-primary" id="sendReminders">
                <i class="bi bi-envelope"></i> Send Reminders
            </button>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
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
                    <a href="?" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Overdue Loans Table -->
    <div class="card">
        <div class="card-body">
            <?php if (empty($loans)): ?>
                <div class="text-center py-5">
                    <div class="mb-3">
                        <i class="bi bi-check-circle text-success" style="font-size: 3rem;"></i>
                    </div>
                    <h5>No overdue loans found</h5>
                    <p class="text-muted">
                        <?php echo !empty($search) ? 'Try a different search term.' : 'All books have been returned on time!'; ?>
                    </p>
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
                                <th>Days Overdue</th>
                                <th>Fine</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_fine = 0;
                            $today = new DateTime();
                            $fine_per_day = 5.00; // $5 per day fine
                            
                            foreach ($loans as $loan): 
                                $due_date = new DateTime($loan['due_date']);
                                $interval = $today->diff($due_date);
                                $days_overdue = $interval->invert ? $interval->days : 0;
                                $fine = $days_overdue * $fine_per_day;
                                $total_fine += $fine;
                            ?>
                                <tr>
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
                                                <h6 class="mb-0">@<?php echo htmlspecialchars($loan['username']); ?></h6>
                                                <div class="text-muted small"><?php echo htmlspecialchars($loan['email']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($loan['borrowed_date'])); ?></td>
                                    <td class="text-danger fw-bold">
                                        <?php echo date('M j, Y', strtotime($loan['due_date'])); ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-danger"><?php echo $days_overdue; ?> days</span>
                                    </td>
                                    <td class="fw-bold">$<?php echo number_format($fine, 2); ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="view.php?id=<?php echo $loan['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               title="View">
                                                <i class="bi bi-eye"></i>
                                            </a>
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
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-secondary send-reminder" 
                                                    data-loan-id="<?php echo $loan['id']; ?>"
                                                    title="Send Reminder">
                                                <i class="bi bi-envelope"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="5" class="text-end"><strong>Total Uncollected Fines:</strong></td>
                                <td colspan="2" class="fw-bold">$<?php echo number_format($total_fine, 2); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                        &laquo; Previous
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                        Next &raquo;
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?n            <?php endif; ?>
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

<!-- Send Reminder Modal -->
<div class="modal fade" id="sendReminderModal" tabindex="-1" aria-labelledby="sendReminderModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sendReminderModalLabel">Send Overdue Reminder</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="sendReminderForm" method="POST" action="send-reminder.php">
                <div class="modal-body">
                    <input type="hidden" name="loan_id" id="reminderLoanId">
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        This will send an email reminder to the borrower about their overdue book.
                    </div>
                    <div class="mb-3">
                        <label for="reminder_message" class="form-label">Custom Message (optional)</label>
                        <textarea class="form-control" id="reminder_message" name="message" rows="4"
                                 placeholder="Add a custom message to include in the reminder email"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-envelope"></i> Send Reminder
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

// Handle send reminder button click
document.querySelectorAll('.send-reminder').forEach(button => {
    button.addEventListener('click', function() {
        const loanId = this.getAttribute('data-loan-id');
        document.getElementById('reminderLoanId').value = loanId;
        
        // Show the modal
        const modal = new bootstrap.Modal(document.getElementById('sendReminderModal'));
        modal.show();
    });
});

// Handle bulk send reminders
document.getElementById('sendReminders').addEventListener('click', function() {
    if (confirm('Are you sure you want to send reminders to all overdue borrowers?')) {
        // Show loading state
        const button = this;
        const originalText = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Sending...';
        
        // Send AJAX request
        fetch('send-bulk-reminders.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=send_reminders'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('success', data.message || 'Reminders sent successfully!');
            } else {
                showAlert('danger', data.message || 'Failed to send reminders. Please try again.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('danger', 'An error occurred while sending reminders.');
        })
        .finally(() => {
            // Restore button state
            button.disabled = false;
            button.innerHTML = originalText;
        });
    }
});

// Helper function to show alerts
function showAlert(type, message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.role = 'alert';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;
    
    // Insert after the page header
    const header = document.querySelector('h1');
    header.parentNode.insertBefore(alertDiv, header.nextSibling);
    
    // Auto-dismiss after 5 seconds
    setTimeout(() => {
        const alert = bootstrap.Alert.getOrCreateInstance(alertDiv);
        alert.close();
    }, 5000);
}

// Initialize tooltips
var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
});
</script>

<?php include '../../includes/footer.php'; ?>
