<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Function to get base URL
function getBaseUrl() {
    // For command line or testing
    if (php_sapi_name() === 'cli' || !isset($_SERVER['HTTP_HOST'])) {
        return '';
    }
    
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || 
                (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https')) ? 'https://' : 'http://';
    
    $host = $_SERVER['HTTP_HOST'];
    $script_path = dirname($_SERVER['SCRIPT_NAME']);
    
    // Remove 'library-management-system' if it's duplicated in the path
    $script_path = str_replace('/library-management-system/library-management-system', '/library-management-system', $script_path);
    
    // Ensure we don't have double slashes
    $base_url = rtrim($protocol . $host . $script_path, '/');
    return $base_url;
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to check if user is admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Function to redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Function to display flash messages
function setFlashMessage($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

// Function to display flash messages
function showFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'];
        $message = $_SESSION['flash']['message'];
        echo "<div class='alert alert-$type alert-dismissible fade show' role='alert'>
                $message
                <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
              </div>";
        unset($_SESSION['flash']);
    }
}

// Function to sanitize input
function sanitize($data) {
    global $conn;
    return htmlspecialchars(strip_tags(trim($data)));
}

// Function to get book by ID
function getBookById($id) {
    global $conn;
    $id = (int)$id;
    $result = $conn->query("SELECT * FROM books WHERE id = $id");
    return $result->fetch_assoc();
}

// Function to get all books
function getAllBooks($limit = 10, $offset = 0, $search = '') {
    global $conn;
    $search = $conn->real_escape_string($search);
    $where = '';
    
    if (!empty($search)) {
        $where = "WHERE title LIKE '%$search%' OR author LIKE '%$search%' OR isbn LIKE '%$search%'";
    }
    
    $sql = "SELECT * FROM books $where ORDER BY title LIMIT $limit OFFSET $offset";
    $result = $conn->query($sql);
    
    $books = [];
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }
    
    return $books;
}

// Function to get total number of books
function countBooks($search = '') {
    global $conn;
    $search = $conn->real_escape_string($search);
    $where = '';
    
    if (!empty($search)) {
        $where = "WHERE title LIKE '%$search%' OR author LIKE '%$search%' OR isbn LIKE '%$search%'";
    }
    
    $result = $conn->query("SELECT COUNT(*) as count FROM books $where");
    $row = $result->fetch_assoc();
    return $row['count'];
}

// Function to check if a book is available
function isBookAvailable($book_id) {
    global $conn;
    $book_id = (int)$book_id;
    $result = $conn->query("SELECT available_copies FROM books WHERE id = $book_id");
    $book = $result->fetch_assoc();
    return $book && $book['available_copies'] > 0;
}

// Function to borrow a book
function borrowBook($book_id, $user_id) {
    global $conn;
    $book_id = (int)$book_id;
    $user_id = (int)$user_id;
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Check if book is available
        if (!isBookAvailable($book_id)) {
            throw new Exception("Book is not available for borrowing.");
        }
        
        // Calculate due date (14 days from now)
        $due_date = date('Y-m-d H:i:s', strtotime('+14 days'));
        
        // Create loan record
        $stmt = $conn->prepare("INSERT INTO book_loans (book_id, user_id, due_date) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $book_id, $user_id, $due_date);
        $stmt->execute();
        
        // Update available copies
        $conn->query("UPDATE books SET available_copies = available_copies - 1 WHERE id = $book_id");
        
        // Update any pending reservations
        $conn->query("UPDATE reservations SET status = 'fulfilled' WHERE book_id = $book_id AND user_id = $user_id AND status = 'pending'");
        
        // Commit transaction
        $conn->commit();
        return true;
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        return $e->getMessage();
    }
}

// Function to return a book
function returnBook($loan_id) {
    global $conn;
    $loan_id = (int)$loan_id;
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Get loan details
        $result = $conn->query("SELECT book_id FROM book_loans WHERE id = $loan_id");
        if ($result->num_rows === 0) {
            throw new Exception("Loan record not found.");
        }
        $loan = $result->fetch_assoc();
        $book_id = $loan['book_id'];
        
        // Update loan record
        $return_date = date('Y-m-d H:i:s');
        $conn->query("UPDATE book_loans SET return_date = '$return_date', status = 'returned' WHERE id = $loan_id");
        
        // Update available copies
        $conn->query("UPDATE books SET available_copies = available_copies + 1 WHERE id = $book_id");
        
        // Commit transaction
        $conn->commit();
        return true;
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        return $e->getMessage();
    }
}

// Function to reserve a book
function reserveBook($book_id, $user_id) {
    global $conn;
    $book_id = (int)$book_id;
    $user_id = (int)$user_id;
    
    // Check if book is already reserved by this user
    $result = $conn->query("SELECT id FROM reservations WHERE book_id = $book_id AND user_id = $user_id AND status = 'pending'");
    if ($result->num_rows > 0) {
        return "You have already reserved this book.";
    }
    
    // Check if book is available for borrowing
    if (isBookAvailable($book_id)) {
        return "This book is available for borrowing. No need to reserve.";
    }
    
    // Create reservation
    $stmt = $conn->prepare("INSERT INTO reservations (book_id, user_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $book_id, $user_id);
    
    if ($stmt->execute()) {
        return true;
    } else {
        return "Failed to reserve book. Please try again.";
    }
}

// Function to get user's borrowed books
function getUserBorrowedBooks($user_id) {
    global $conn;
    $user_id = (int)$user_id;
    
    $sql = "SELECT bl.*, b.title, b.author, b.isbn 
            FROM book_loans bl 
            JOIN books b ON bl.book_id = b.id 
            WHERE bl.user_id = $user_id AND bl.return_date IS NULL 
            ORDER BY bl.due_date ASC";
    
    $result = $conn->query($sql);
    
    $books = [];
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }
    
    return $books;
}

// Function to get user's reservations
function getUserReservations($user_id) {
    global $conn;
    $user_id = (int)$user_id;
    
    $sql = "SELECT r.*, b.title, b.author, b.isbn 
            FROM reservations r 
            JOIN books b ON r.book_id = b.id 
            WHERE r.user_id = $user_id AND r.status = 'pending' 
            ORDER BY r.reservation_date ASC";
    
    $result = $conn->query($sql);
    
    $reservations = [];
    while ($row = $result->fetch_assoc()) {
        $reservations[] = $row;
    }
    
    return $reservations;
}

// Function to get overdue books
function getOverdueBooks() {
    global $conn;
    $current_date = date('Y-m-d H:i:s');
    
    $sql = "SELECT bl.*, b.title, b.isbn, u.username, u.email 
            FROM book_loans bl 
            JOIN books b ON bl.book_id = b.id 
            JOIN users u ON bl.user_id = u.id 
            WHERE bl.due_date < '$current_date' AND bl.return_date IS NULL";
    
    $result = $conn->query($sql);
    
    $books = [];
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }
    
    return $books;
}

// Function to generate report
function generateReport($type, $start_date = null, $end_date = null) {
    global $conn;
    
    $where = [];
    if ($start_date) {
        $where[] = "DATE(bl.borrowed_date) >= '$start_date'";
    }
    if ($end_date) {
        $where[] = "DATE(bl.borrowed_date) <= '$end_date'";
    }
    
    $where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
    
    switch ($type) {
        case 'borrowed_books':
            $sql = "SELECT b.*, COUNT(bl.id) as times_borrowed 
                    FROM books b 
                    LEFT JOIN book_loans bl ON b.id = bl.book_id 
                    $where_clause
                    GROUP BY b.id 
                    ORDER BY times_borrowed DESC";
            break;
            
        case 'popular_books':
            $sql = "SELECT b.*, COUNT(bl.id) as times_borrowed 
                    FROM books b 
                    LEFT JOIN book_loans bl ON b.id = bl.book_id 
                    $where_clause
                    GROUP BY b.id 
                    ORDER BY times_borrowed DESC 
                    LIMIT 10";
            break;
            
        case 'overdue_books':
            $current_date = date('Y-m-d');
            $sql = "SELECT b.*, bl.due_date, DATEDIFF('$current_date', bl.due_date) as days_overdue, u.username 
                    FROM book_loans bl 
                    JOIN books b ON bl.book_id = b.id 
                    JOIN users u ON bl.user_id = u.id 
                    WHERE bl.return_date IS NULL AND bl.due_date < '$current_date' 
                    ORDER BY days_overdue DESC";
            break;
            
        default:
            return [];
    }
    
    $result = $conn->query($sql);
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return $data;
}
