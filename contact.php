<?php
require_once __DIR__ . '/includes/functions.php';

$page_title = 'Contact Us';
$success_message = '';
$error_message = '';

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Basic validation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        try {
            // In a real application, you would send an email here
            // For now, we'll just log the message
            $log_message = "Contact Form Submission:\n" .
                          "Name: $name\n" .
                          "Email: $email\n" .
                          "Subject: $subject\n" .
                          "Message: $message\n" .
                          "IP: " . $_SERVER['REMOTE_ADDR'] . "\n" .
                          "Time: " . date('Y-m-d H:i:s') . "\n\n";
            
            // Log to a file (make sure the directory is writable)
            $log_file = __DIR__ . '/contact_log.txt';
            file_put_contents($log_file, $log_message, FILE_APPEND);
            
            // Set success message
            $success_message = 'Thank you for contacting us! We will get back to you soon.';
            
            // Clear form
            $name = $email = $subject = $message = '';
            
        } catch (Exception $e) {
            $error_message = 'An error occurred while sending your message. Please try again later.';
            error_log('Contact form error: ' . $e->getMessage());
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo getBaseUrl(); ?>">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Contact Us</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h1 class="h3 mb-0">Contact Us</h1>
                    <p class="text-muted mb-0">Have questions? We're here to help.</p>
                </div>
                <div class="card-body">
                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success">
                            <?php echo $success_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger">
                            <?php echo $error_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <h5 class="mb-3">Get in Touch</h5>
                            <p>We'd love to hear from you. Fill out the form and our team will get back to you as soon as possible.</p>
                            
                            <div class="d-flex align-items-start mb-3">
                                <div class="me-3 text-primary">
                                    <i class="bi bi-geo-alt-fill" style="font-size: 1.5rem;"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">Our Location</h6>
                                    <p class="mb-0 text-muted">123 Library Street<br>Knowledge City, 10001</p>
                                </div>
                            </div>
                            
                            <div class="d-flex align-items-start mb-3">
                                <div class="me-3 text-primary">
                                    <i class="bi bi-envelope-fill" style="font-size: 1.5rem;"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">Email Us</h6>
                                    <p class="mb-0 text-muted">info@libraryms.com<br>support@libraryms.com</p>
                                </div>
                            </div>
                            
                            <div class="d-flex align-items-start">
                                <div class="me-3 text-primary">
                                    <i class="bi bi-telephone-fill" style="font-size: 1.5rem;"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">Call Us</h6>
                                    <p class="mb-0 text-muted">+1 (555) 123-4567<br>Mon - Fri, 9:00 AM - 6:00 PM</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <form method="POST" action="" id="contactForm" novalidate>
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" required 
                                           value="<?php echo htmlspecialchars($name ?? ''); ?>">
                                    <div class="invalid-feedback">Please enter your name.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" required
                                           value="<?php echo htmlspecialchars($email ?? ''); ?>">
                                    <div class="invalid-feedback">Please enter a valid email address.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="subject" name="subject" required
                                           value="<?php echo htmlspecialchars($subject ?? ''); ?>">
                                    <div class="invalid-feedback">Please enter a subject.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="message" class="form-label">Your Message <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="message" name="message" rows="4" required><?php echo htmlspecialchars($message ?? ''); ?></textarea>
                                    <div class="invalid-feedback">Please enter your message.</div>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-send me-2"></i> Send Message
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Map -->
            <div class="card shadow-sm mt-4">
                <div class="card-body p-0">
                    <div class="ratio ratio-16x9">
                        <iframe 
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3022.9663095343008!2d-74.00425872426493!3d40.74076987932881!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89c259bf5c1654f3%3A0xc80f9cfce5383d5d!2sMadison%20Square%20Garden!5e0!3m2!1sen!2sus!4v1620000000000!5m2!1sen!2sus" 
                            style="border:0;" 
                            allowfullscreen="" 
                            loading="lazy">
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Client-side form validation
(function () {
    'use strict'
    
    // Fetch the form we want to apply custom Bootstrap validation styles to
    var form = document.getElementById('contactForm')
    
    // Prevent form submission if any field is invalid
    form.addEventListener('submit', function (event) {
        if (!form.checkValidity()) {
            event.preventDefault()
            event.stopPropagation()
        }
        
        form.classList.add('was-validated')
    }, false)
})()
</script>

<?php include 'includes/footer.php'; ?>
