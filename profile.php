<?php
require_once __DIR__ . '/includes/functions.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    setFlashMessage('warning', 'Please login to view your profile.');
    redirect(getBaseUrl() . '/login.php?redirect=' . urlencode(getCurrentUrl()));
}

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);

if (!$user) {
    setFlashMessage('danger', 'User not found.');
    redirect(getBaseUrl() . '/');
}

$page_title = 'My Profile';
$success_message = '';
$error_message = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate input
    if (empty($name) || empty($email)) {
        $error_message = 'Name and email are required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        // Check if email is already taken by another user
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error_message = 'This email is already registered.';
        } else {
            $update_fields = [];
            $update_data = [];
            $types = '';
            
            // Update basic info
            $update_fields[] = "name = ?";
            $update_fields[] = "email = ?";
            $update_fields[] = "phone = ?";
            $update_fields[] = "address = ?";
            $update_data[] = $name;
            $update_data[] = $email;
            $update_data[] = $phone;
            $update_data[] = $address;
            $types .= 'ssss';
            
            // Update password if provided
            if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
                if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                    $error_message = 'Please fill in all password fields to change your password.';
                } elseif ($new_password !== $confirm_password) {
                    $error_message = 'New password and confirm password do not match.';
                } elseif (strlen($new_password) < 6) {
                    $error_message = 'Password must be at least 6 characters long.';
                } else {
                    // Verify current password
                    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $user_data = $result->fetch_assoc();
                    
                    if (!password_verify($current_password, $user_data['password'])) {
                        $error_message = 'Current password is incorrect.';
                    } else {
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $update_fields[] = "password = ?";
                        $update_data[] = $hashed_password;
                        $types .= 's';
                    }
                }
            }
            
            // If no errors, update the profile
            if (empty($error_message)) {
                $sql = "UPDATE users SET " . implode(", ", $update_fields) . " WHERE id = ?";
                $update_data[] = $user_id;
                $types .= 'i';
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$update_data);
                
                if ($stmt->execute()) {
                    // Update session data
                    $_SESSION['name'] = $name;
                    $_SESSION['email'] = $email;
                    
                    $success_message = 'Profile updated successfully!';
                    // Refresh user data
                    $user = getUserById($user_id);
                } else {
                    $error_message = 'Failed to update profile. Please try again.';
                }
            }
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 mb-4">
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <div class="avatar-circle mb-3">
                            <i class="bi bi-person" style="font-size: 3rem; color: #6c757d;"></i>
                        </div>
                        <h5 class="mb-0"><?php echo htmlspecialchars($user['name']); ?></h5>
                        <p class="text-muted mb-0"><?php echo ucfirst($user['role']); ?></p>
                    </div>
                    <hr>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="<?php echo getBaseUrl(); ?>/profile.php">
                                <i class="bi bi-person me-2"></i> My Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo getBaseUrl(); ?>/member/borrowed-books.php">
                                <i class="bi bi-book me-2"></i> My Books
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo getBaseUrl(); ?>/member/reservations.php">
                                <i class="bi bi-bookmark me-2"></i> My Reservations
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo getBaseUrl(); ?>/member/history.php">
                                <i class="bi bi-clock-history me-2"></i> History
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-danger" href="<?php echo getBaseUrl(); ?>/logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-9">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h4 class="mb-0">My Profile</h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger"><?php echo $error_message; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <h5 class="border-bottom pb-2 mb-4">Personal Information</h5>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" required 
                                       value="<?php echo htmlspecialchars($user['name']); ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" required 
                                       value="<?php echo htmlspecialchars($user['email']); ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="address" class="form-label">Address</label>
                                <textarea class="form-control" id="address" name="address" rows="1"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="col-md-12 mt-4">
                                <h5 class="border-bottom pb-2 mb-4">Change Password</h5>
                                <p class="text-muted small">Leave these fields blank if you don't want to change your password.</p>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                            </div>
                            
                            <div class="col-12 mt-4">
                                <button type="submit" name="update_profile" class="btn btn-primary px-4">
                                    <i class="bi bi-save me-2"></i> Save Changes
                                </button>
                                <a href="<?php echo getBaseUrl(); ?>" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-lg me-2"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Account Information -->
            <div class="card shadow-sm mt-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Account Information</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <tbody>
                                <tr>
                                    <th style="width: 30%;">Member Since</th>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                </tr>
                                <tr>
                                    <th>Last Login</th>
                                    <td><?php echo !empty($user['last_login']) ? date('M j, Y g:i A', strtotime($user['last_login'])) : 'Never'; ?></td>
                                </tr>
                                <tr>
                                    <th>Account Status</th>
                                    <td>
                                        <span class="badge bg-<?php echo ($user['status'] === 'active') ? 'success' : 'danger'; ?>">
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Role</th>
                                    <td><?php echo ucfirst($user['role']); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 120px;
    height: 120px;
    background-color: #e9ecef;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}
.nav-link {
    color: #495057;
    padding: 0.5rem 0;
}
.nav-link:hover, .nav-link.active {
    color: #0d6efd;
}
.nav-link i {
    width: 20px;
    text-align: center;
}
</style>

<?php include 'includes/footer.php'; ?>
