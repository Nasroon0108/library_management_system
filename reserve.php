<?php
require_once __DIR__ . '/includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    setFlashMessage('warning', 'Please login to reserve books.');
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

// Start transaction
$conn->begin_transaction();

try {
    // 1. Check if the book exists and is available
    $book = $conn->query("SELECT * FROM books WHERE id = $book_id FOR UPDATE")->fetch_assoc();
    
    if (!$book) {
        throw new Exception('Book not found.');
    }
    
    // 2. Check if user already has an active reservation for this book
    $existing_reservation = $conn->query("
        SELECT * FROM reservations 
        WHERE user_id = $user_id AND book_id = $book_id AND status = 'pending'
    ")->fetch_assoc();
    
    if ($existing_reservation) {
        throw new Exception('You already have an active reservation for this book.');
    }
    
    // 3. Check if user already has this book borrowed
    $existing_loan = $conn->query("
        SELECT * FROM book_loans 
        WHERE user_id = $user_id AND book_id = $book_id AND return_date IS NULL
    ")->fetch_assoc();
    
    if ($existing_loan) {
        throw new Exception('You have already borrowed this book. It is due on ' . date('M j, Y', strtotime($existing_loan['due_date'])) . '.');
    }
    
    // 4. Check if the book is currently available
    if ($book['available_copies'] > 0) {
        throw new Exception('This book is currently available. You can borrow it directly from the book page.');
    }
    
    // 5. Check user's reservation limit (e.g., max 3 active reservations)
    $active_reservations = $conn->query("
        SELECT COUNT(*) as count FROM reservations 
        WHERE user_id = $user_id AND status = 'pending'
    ")->fetch_assoc()['count'];
    
    $max_reservations = 3; // Adjust as needed
    if ($active_reservations >= $max_reservations) {
        throw new Exception("You can have a maximum of $max_reservations active reservations at a time.");
    }
    
    // 6. Check if there are too many reservations for this book (optional)
    $book_reservations = $conn->query("
        SELECT COUNT(*) as count FROM reservations 
        WHERE book_id = $book_id AND status = 'pending'
    ")->fetch_assoc()['count'];
    
    $max_reservations_per_book = 10; // Adjust as needed
    if ($book_reservations >= $max_reservations_per_book) {
        throw new Exception('This book has too many pending reservations. Please try again later.');
    }
    
    // 7. Create a new reservation
    $stmt = $conn->prepare("
        INSERT INTO reservations (book_id, user_id, reservation_date, status) 
        VALUES (?, ?, ?, 'pending')
    ");
    $stmt->bind_param("iis", $book_id, $user_id, $current_date);
    $stmt->execute();
    
    $reservation_id = $conn->insert_id;
    
    // 8. Get the position in the queue
    $position = $conn->query("
        SELECT COUNT(*) as position
        FROM reservations
        WHERE book_id = $book_id 
        AND status = 'pending'
        AND reservation_date <= '$current_date'
        AND id <= $reservation_id
    ")->fetch_assoc()['position'];
    
    // 9. Commit transaction
    $conn->commit();
    
    // 10. Set success message with position in queue
    $success_message = "Book reserved successfully! ";
    $success_message .= "You are #$position in the queue. ";
    $success_message .= "You will be notified when the book becomes available.";
    
    setFlashMessage('success', $success_message);
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    setFlashMessage('danger', $e->getMessage());
}

// Redirect back to the book page or where the request came from
$redirect_url = isset($_POST['redirect']) ? $_POST['redirect'] : getBaseUrl() . "/book.php?id=$book_id";
redirect($redirect_url);
?>
