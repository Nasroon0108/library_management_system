<?php
require_once __DIR__ . '/includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('/library-management-system/' . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'member/dashboard.php'));
}

$error = '';

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password, role, full_name FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                
                // Redirect based on role
                $redirect = $user['role'] === 'admin' ? '/library-management-system/admin/dashboard.php' : '/library-management-system/member/dashboard.php';
                redirect($redirect);
            } else {
                $error = 'Invalid username or password.';
            }
        } else {
            $error = 'Invalid username or password.';
        }
    }
    
    if ($error) {
        setFlashMessage('danger', $error);
    }
}

$page_title = 'Login';
?>

<?php include 'includes/header.php'; ?>

<div class="row justify-content-center login-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card login-card">
            <div class="card-header">
                <h2 class="h4 mb-0">Welcome back</h2>
                <small>Sign in to continue to LibraryMS</small>
            </div>
            <div class="card-body">
                <?php showFlashMessage(); ?>
                
                <form method="POST" action="" novalidate>
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                            <input type="text" class="form-control" id="username" name="username" required 
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" placeholder="Enter your username">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required placeholder="Enter your password">
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="remember" name="remember">
                            <label class="form-check-label" for="remember">Remember me</label>
                        </div>
                        <div>
                            <a href="/library-management-system/forgot-password.php">Forgot?</a>
                        </div>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">Login</button>
                    </div>

                    <div class="text-center my-3">
                        <small class="text-muted">Or continue with</small>
                        <div class="d-flex gap-2 justify-content-center mt-2">
                            <a href="#" class="btn btn-outline-secondary btn-social"><i class="bi bi-google"></i> Google</a>
                            <a href="#" class="btn btn-outline-secondary btn-social"><i class="bi bi-github"></i> GitHub</a>
                        </div>
                    </div>
                </form>
                
                <div class="mt-3 text-center">
                    <p class="mb-0">Don't have an account? <a href="/library-management-system/register.php">Register here</a></p>
                    <p class="mb-0"><a href="/library-management-system/forgot-password.php">Forgot your password?</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
