<?php
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    setFlashMessage('danger', 'You do not have permission to access this page.');
    redirect(getBaseUrl() . '/login.php');
}

$page_title = 'Add New Book';
$errors = [];
$book = [
    'title' => '',
    'author' => '',
    'isbn' => '',
    'publisher' => '',
    'publication_year' => '',
    'category' => '',
    'description' => '',
    'total_copies' => 1,
    'available_copies' => 1,
    'cover_image' => ''
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $book['title'] = trim($_POST['title'] ?? '');
    $book['author'] = trim($_POST['author'] ?? '');
    $book['isbn'] = trim($_POST['isbn'] ?? '');
    $book['publisher'] = trim($_POST['publisher'] ?? '');
    $book['publication_year'] = (int)($_POST['publication_year'] ?? date('Y'));
    $book['category'] = trim($_POST['category'] ?? '');
    $book['description'] = trim($_POST['description'] ?? '');
    $book['total_copies'] = max(1, (int)($_POST['total_copies'] ?? 1));
    $book['available_copies'] = $book['total_copies']; // Initially, all copies are available
    
    // Validate required fields
    if (empty($book['title'])) {
        $errors[] = 'Title is required';
    }
    if (empty($book['author'])) {
        $errors[] = 'Author is required';
    }
    if (empty($book['isbn'])) {
        $errors[] = 'ISBN is required';
    }
    
    // Handle file upload
    $upload_dir = __DIR__ . '/../../uploads/books/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_info = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($file_info, $_FILES['cover_image']['tmp_name']);
        
        if (in_array($mime_type, $allowed_types)) {
            $file_extension = pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $file_path)) {
                $book['cover_image'] = $file_name;
            } else {
                $errors[] = 'Failed to upload cover image';
            }
        } else {
            $errors[] = 'Invalid file type. Only JPG, PNG, and GIF are allowed.';
        }
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        $stmt = $conn->prepare(
            "INSERT INTO books (title, author, isbn, publisher, publication_year, category, 
                              description, total_copies, available_copies, cover_image, created_at) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        
        $stmt->bind_param(
            'ssssissiis',
            $book['title'],
            $book['author'],
            $book['isbn'],
            $book['publisher'],
            $book['publication_year'],
            $book['category'],
            $book['description'],
            $book['total_copies'],
            $book['available_copies'],
            $book['cover_image']
        );
        
        if ($stmt->execute()) {
            $book_id = $stmt->insert_id;
            setFlashMessage('success', 'Book added successfully!');
            redirect(getBaseUrl() . '/admin/books/');
        } else {
            $errors[] = 'Failed to add book: ' . $conn->error;
        }
    }
}
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo getBaseUrl(); ?>/admin/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?php echo getBaseUrl(); ?>/admin/books/">Books</a></li>
            <li class="breadcrumb-item active" aria-current="page">Add New Book</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h2 class="h4 mb-0">Add New Book</h2>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="title" name="title" required 
                                           value="<?php echo htmlspecialchars($book['title']); ?>">
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="author" class="form-label">Author <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="author" name="author" required
                                                   value="<?php echo htmlspecialchars($book['author']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="isbn" class="form-label">ISBN <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="isbn" name="isbn" required
                                                   value="<?php echo htmlspecialchars($book['isbn']); ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="publisher" class="form-label">Publisher</label>
                                            <input type="text" class="form-control" id="publisher" name="publisher"
                                                   value="<?php echo htmlspecialchars($book['publisher']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="publication_year" class="form-label">Publication Year</label>
                                            <input type="number" class="form-control" id="publication_year" name="publication_year" 
                                                   min="1800" max="<?php echo date('Y') + 1; ?>" 
                                                   value="<?php echo $book['publication_year']; ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="category" class="form-label">Category</label>
                                            <select class="form-select" id="category" name="category">
                                                <option value="">Select a category</option>
                                                <option value="Fiction" <?php echo $book['category'] === 'Fiction' ? 'selected' : ''; ?>>Fiction</option>
                                                <option value="Non-Fiction" <?php echo $book['category'] === 'Non-Fiction' ? 'selected' : ''; ?>>Non-Fiction</option>
                                                <option value="Science" <?php echo $book['category'] === 'Science' ? 'selected' : ''; ?>>Science</option>
                                                <option value="Technology" <?php echo $book['category'] === 'Technology' ? 'selected' : ''; ?>>Technology</option>
                                                <option value="History" <?php echo $book['category'] === 'History' ? 'selected' : ''; ?>>History</option>
                                                <option value="Biography" <?php echo $book['category'] === 'Biography' ? 'selected' : ''; ?>>Biography</option>
                                                <option value="Romance" <?php echo $book['category'] === 'Romance' ? 'selected' : ''; ?>>Romance</option>
                                                <option value="Mystery" <?php echo $book['category'] === 'Mystery' ? 'selected' : ''; ?>>Mystery</option>
                                                <option value="Fantasy" <?php echo $book['category'] === 'Fantasy' ? 'selected' : ''; ?>>Fantasy</option>
                                                <option value="Other" <?php echo $book['category'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="total_copies" class="form-label">Total Copies</label>
                                            <input type="number" class="form-control" id="total_copies" name="total_copies" 
                                                   min="1" value="<?php echo $book['total_copies']; ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($book['description']); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h5 class="card-title">Book Cover</h5>
                                        <div class="text-center mb-3">
                                            <img id="coverPreview" src="<?php echo !empty($book['cover_image']) ? getBaseUrl() . '/uploads/books/' . $book['cover_image'] : getBaseUrl() . '/assets/img/no-cover.jpg'; ?>" 
                                                 class="img-fluid mb-2 border rounded" style="max-height: 300px;" alt="Book Cover">
                                        </div>
                                        <div class="mb-3">
                                            <label for="cover_image" class="form-label">Upload Cover Image</label>
                                            <input type="file" class="form-control" id="cover_image" name="cover_image" 
                                                   accept="image/jpeg, image/png, image/gif" onchange="previewCover(this)">
                                            <div class="form-text">JPG, PNG or GIF (Max 2MB)</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-grid gap-2 mt-3">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save"></i> Save Book
                                    </button>
                                    <a href="<?php echo getBaseUrl(); ?>/admin/books/" class="btn btn-outline-secondary">
                                        <i class="bi bi-x-circle"></i> Cancel
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function previewCover(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            document.getElementById('coverPreview').src = e.target.result;
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Auto-format ISBN
const isbnInput = document.getElementById('isbn');
if (isbnInput) {
    isbnInput.addEventListener('input', function(e) {
        // Remove any non-alphanumeric characters
        let value = e.target.value.replace(/[^\dXx-]/g, '');
        
        // Format as ISBN (XXX-X-XXXX-XXXX-X or X-XXXX-XXXX-X)
        if (value.length > 1) {
            if (value.length <= 3) {
                value = value.replace(/^(\d{1,3})/, '$1-');
            } else if (value.length <= 5) {
                value = value.replace(/^(\d{1,3})(\d{0,1})/, '$1-$2');
            } else if (value.length <= 10) {
                value = value.replace(/^(\d{1,3})(\d{1})(\d{0,4})/, '$1-$2-$3');
            } else {
                value = value.replace(/^(\d{1,3})(\d{1})(\d{4})(\d{0,4})(\d{0,1})/, '$1-$2-$3-$4-$5');
            }
            
            // Remove any trailing dash
            value = value.replace(/-+$/, '');
        }
        
        e.target.value = value;
    });
}
</script>

<?php include '../../includes/footer.php'; ?>
