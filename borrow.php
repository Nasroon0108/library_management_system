<?php
require_once __DIR__ . '/includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    setFlashMessage('warning', 'Please login to borrow books.');
    redirect(getBaseUrl() . '/login.php?redirect=' . urlencode(getCurrentUrl()));
}

// Check if book ID is provided
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['book_id'])) {
    setFlashMessage('danger', 'Invalid request.');
    redirect(getBaseUrl() . '/books.php');
}

$book_id = (int)$_POST['book_id'];
$user_id = $_SESSION['user_id'];
$current_date = date('Y-m-d H:i:s');
$due_date = date('Y-m-d', strtotime('+14 days')); // 2 weeks borrowing period

// Start transaction
$conn->begin_transaction();

try {
    // 1. Check if the book exists and is available
    $book = $conn->query("SELECT * FROM books WHERE id = $book_id AND available_copies > 0 FOR UPDATE")->fetch_assoc();
    
    if (!$book) {
        throw new Exception('This book is not available for borrowing at the moment.');
    }
    
    // 2. Check if user has reached the maximum borrowing limit (e.g., 5 books)
    $borrowed_count = $conn->query("SELECT COUNT(*) as count FROM book_loans WHERE user_id = $user_id AND return_date IS NULL")->fetch_assoc()['count'];
    $max_books_allowed = 5; // You can adjust this value
    
    if ($borrowed_count >= $max_books_allowed) {
        throw new Exception("You have reached the maximum number of books you can borrow ($max_books_allowed). Please return some books first.");
    }
    
    // 3. Check if user already has this book borrowed
    $existing_loan = $conn->query("SELECT * FROM book_loans WHERE user_id = $user_id AND book_id = $book_id AND return_date IS NULL")->fetch_assoc();
    
    if ($existing_loan) {
        throw new Exception('You have already borrowed this book. It is due on ' . date('M j, Y', strtotime($existing_loan['due_date'])) . '.');
    }
    
    // 4. Check if user has any overdue books
    $overdue_books = $conn->query("SELECT COUNT(*) as count FROM book_loans WHERE user_id = $user_id AND due_date < CURDATE() AND return_date IS NULL")->fetch_assoc()['count'];
    
    if ($overdue_books > 0) {
        throw new Exception('You have overdue books. Please return them before borrowing new ones.');
    }
    
    // 5. Check if user has any unpaid fines
    $unpaid_fines = $conn->query("SELECT SUM(amount) as total FROM fines WHERE user_id = $user_id AND paid = 0")->fetch_assoc()['total'];
    
    if ($unpaid_fines > 0) {
        throw new Exception('You have unpaid fines. Please clear your fines before borrowing new books.');
    }
    
    // 6. Check if user has a reservation for this book
    $reservation = $conn->query("SELECT * FROM reservations WHERE user_id = $user_id AND book_id = $book_id AND status = 'pending'")->fetch_assoc();
    
    // 7. If user has a reservation, mark it as fulfilled
    if ($reservation) {
        $conn->query("UPDATE reservations SET status = 'fulfilled', updated_at = '$current_date' WHERE id = {$reservation['id']}");
    } else {
        // Check if there are any pending reservations from other users
        $pending_reservations = $conn->query("SELECT * FROM reservations WHERE book_id = $book_id AND status = 'pending' ORDER BY reservation_date ASC LIMIT 1")->fetch_assoc();
        
        if ($pending_reservations) {
            throw new Exception('This book is currently reserved by another user.');
        }
    }
    
    // 8. Create a new book loan
    $stmt = $conn->prepare("INSERT INTO book_loans (book_id, user_id, borrowed_date, due_date, status) VALUES (?, ?, ?, ?, 'borrowed')");
    $stmt->bind_param("iiss", $book_id, $user_id, $current_date, $due_date);
    $stmt->execute();
    
    // 9. Decrement available copies
    $conn->query("UPDATE books SET available_copies = available_copies - 1 WHERE id = $book_id");
    
    // 10. Commit transaction
    $conn->commit();
    
    // 11. Set success message
    setFlashMessage('success', 'Book borrowed successfully! Please return it by ' . date('M j, Y', strtotime($due_date)) . '.');
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    setFlashMessage('danger', $e->getMessage());
}

// Redirect back to the book page or books list
$redirect_url = isset($_POST['redirect']) ? $_POST['redirect'] : getBaseUrl() . "/book.php?id=$book_id";
redirect($redirect_url);
?>
