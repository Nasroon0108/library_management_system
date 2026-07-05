<?php
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    setFlashMessage('warning', 'Please login to return books.');
    redirect(getBaseUrl() . '/login.php?redirect=' . urlencode(getCurrentUrl()));
}

// Check if loan ID is provided
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['loan_id'])) {
    setFlashMessage('danger', 'Invalid request.');
    redirect(getBaseUrl() . '/member/borrowed-books.php');
}

$loan_id = (int)$_POST['loan_id'];
$user_id = $_SESSION['user_id'];
$current_date = date('Y-m-d H:i:s');

// Start transaction
$conn->begin_transaction();

try {
    // 1. Get the loan details with book information
    $loan = $conn->query("
        SELECT bl.*, b.title, b.available_copies, b.total_copies 
        FROM book_loans bl
        JOIN books b ON bl.book_id = b.id
        WHERE bl.id = $loan_id AND bl.user_id = $user_id AND bl.return_date IS NULL
        FOR UPDATE
    ")->fetch_assoc();
    
    if (!$loan) {
        throw new Exception('Invalid loan or book already returned.');
    }
    
    $book_id = $loan['book_id'];
    $is_overdue = strtotime($loan['due_date']) < time();
    $days_overdue = $is_overdue ? floor((time() - strtotime($loan['due_date'])) / (60 * 60 * 24)) : 0;
    
    // 2. Update the book loan with return date
    $stmt = $conn->prepare("UPDATE book_loans SET return_date = ?, status = 'returned' WHERE id = ?");
    $stmt->bind_param("si", $current_date, $loan_id);
    $stmt->execute();
    
    // 3. Increment available copies
    $conn->query("UPDATE books SET available_copies = available_copies + 1 WHERE id = $book_id");
    
    // 4. Check for reservations and notify next in line if any
    $reservation = $conn->query("
        SELECT r.*, u.email, u.name 
        FROM reservations r
        JOIN users u ON r.user_id = u.id
        WHERE r.book_id = $book_id AND r.status = 'pending'
        ORDER BY r.reservation_date ASC
        LIMIT 1
    ")->fetch_assoc();
    
    if ($reservation) {
        // Update the reservation status
        $conn->query("UPDATE reservations SET status = 'ready_for_pickup', updated_at = '$current_date' WHERE id = {$reservation['id']}");
        
        // Here you would typically send an email notification to the user
        // For now, we'll just log it
        error_log("Book #$book_id is now available for user #{$reservation['user_id']} ({$reservation['email']})");
    }
    
    // 5. Check for overdue and apply fine if needed
    if ($is_overdue) {
        $fine_rate_per_day = 1.00; // $1 per day
        $fine_amount = $days_overdue * $fine_rate_per_day;
        $max_fine = 20.00; // Maximum fine per book
        $fine_amount = min($fine_amount, $max_fine);
        
        // Insert fine record
        $fine_description = "Late return: " . $loan['title'] . " (Overdue by $days_overdue day" . ($days_overdue > 1 ? 's' : '') . ")";
        $stmt = $conn->prepare("INSERT INTO fines (user_id, book_loan_id, amount, description, status) VALUES (?, ?, ?, ?, 'unpaid')");
        $stmt->bind_param("iids", $user_id, $loan_id, $fine_amount, $fine_description);
        $stmt->execute();
        
        // Set a message about the fine
        $fine_message = " A fine of $$fine_amount has been applied for late return.";
    }
    
    // 6. Commit transaction
    $conn->commit();
    
    // 7. Set success message
    $success_message = 'Book returned successfully!' . ($fine_message ?? '');
    setFlashMessage('success', $success_message);
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    setFlashMessage('danger', 'Error returning book: ' . $e->getMessage());
}

// Redirect back to borrowed books page
redirect(getBaseUrl() . '/member/borrowed-books.php');
?>
