<?php
require_once __DIR__ . '/../../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    setFlashMessage('danger', 'You do not have permission to access this page.');
    redirect(getBaseUrl() . '/login.php');
}

$page_title = 'Add New Member';
$errors = [];
$member = [
    'username' => '',
    'email' => '',
    'name' => '',
    'phone' => '',
    'address' => '',
    'role' => 'member'
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $member['username'] = trim($_POST['username'] ?? '');
    $member['email'] = trim($_POST['email'] ?? '');
    $member['name'] = trim($_POST['name'] ?? '');
    $member['phone'] = trim($_POST['phone'] ?? '');
    $member['address'] = trim($_POST['address'] ?? '');
    $member['role'] = 'member'; // Default role for new members
    
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate required fields
    if (empty($member['username'])) {
        $errors[] = 'Username is required';
    } elseif (strlen($member['username']) < 3) {
        $errors[] = 'Username must be at least 3 characters long';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $member['username'])) {
        $errors[] = 'Username can only contain letters, numbers, and underscores';
    }
    
    if (empty($member['email'])) {
        $errors[] = 'Email is required';
    } elseif (!filter_var($member['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long';
    } elseif ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    // Check if username or email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param('ss', $member['username'], $member['email']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $existing = $result->fetch_assoc();
        if (strtolower($member['username']) === strtolower($existing['username'])) {
            $errors[] = 'Username already exists';
        }
        if (strtolower($member['email']) === strtolower($existing['email'])) {
            $errors[] = 'Email already registered';
        }
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare(
            "INSERT INTO users (username, email, password, name, phone, address, role, created_at) 
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        
        $stmt->bind_param(
            'sssssss',
            $member['username'],
            $member['email'],
            $hashed_password,
            $member['name'],
            $member['phone'],
            $member['address'],
            $member['role']
        );
        
        if ($stmt->execute()) {
            $member_id = $stmt->insert_id;
            setFlashMessage('success', 'Member added successfully!');
            redirect(getBaseUrl() . '/admin/members/');
        } else {
            $errors[] = 'Failed to add member: ' . $conn->error;
        }
    }
}
?>

<?php include '../../includes/header.php'; ?>

<div class="container">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo getBaseUrl(); ?>/admin/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?php echo getBaseUrl(); ?>/admin/members/">Members</a></li>
            <li class="breadcrumb-item active" aria-current="page">Add New Member</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h2 class="h4 mb-0">Add New Member</h2>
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

                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text">@</span>
                                        <input type="text" class="form-control" id="username" name="username" required 
                                               value="<?php echo htmlspecialchars($member['username']); ?>">
                                    </div>
                                    <div class="form-text">3-20 characters, letters, numbers, and underscores only</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" required
                                           value="<?php echo htmlspecialchars($member['email']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <div class="form-text">At least 6 characters</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="name" name="name"
                                           value="<?php echo htmlspecialchars($member['name']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone"
                                           value="<?php echo htmlspecialchars($member['phone']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($member['address']); ?></textarea>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="<?php echo getBaseUrl(); ?>/admin/members/" class="btn btn-outline-secondary me-md-2">
                                <i class="bi bi-x-circle"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-person-plus"></i> Add Member
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Password strength indicator
const passwordInput = document.getElementById('password');
const confirmPasswordInput = document.getElementById('confirm_password');
const passwordStrength = document.createElement('div');
passwordStrength.className = 'form-text';
passwordInput.parentNode.appendChild(passwordStrength);

passwordInput.addEventListener('input', function() {
    const password = this.value;
    let strength = 0;
    
    // Check password strength
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]+/)) strength++;
    if (password.match(/[A-Z]+/)) strength++;
    if (password.match(/[0-9]+/)) strength++;
    if (password.match(/[!@#$%^&*(),.?":{}|<>]+/)) strength++;
    
    // Update strength indicator
    const strengthText = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong', 'Very Strong'][strength];
    const strengthClass = ['text-danger', 'text-danger', 'text-warning', 'text-info', 'text-primary', 'text-success'][strength];
    
    passwordStrength.textContent = `Strength: ${strengthText}`;
    passwordStrength.className = `form-text ${strengthClass}`;
});

// Confirm password match
confirmPasswordInput.addEventListener('input', function() {
    if (this.value !== passwordInput.value) {
        this.setCustomValidity('Passwords do not match');
    } else {
        this.setCustomValidity('');
    }
});
</script>

<?php include '../../includes/footer.php'; ?>
