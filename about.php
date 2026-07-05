<?php
require_once __DIR__ . '/includes/functions.php';

$page_title = 'About Us';
?>

<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo getBaseUrl(); ?>">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">About Us</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- Hero Section -->
            <div class="text-center mb-5">
                <h1 class="display-4 fw-bold mb-3">About Our Library</h1>
                <p class="lead text-muted mb-4">Empowering minds through knowledge, one book at a time.</p>
                <div class="border-bottom mx-auto" style="width: 80px; height: 3px; background-color: #0d6efd;"></div>
            </div>

            <!-- Our Story -->
            <div class="card shadow-sm mb-5">
                <div class="row g-0">
                    <div class="col-md-6 d-flex align-items-center">
                        <img src="https://images.unsplash.com/photo-1507842217343-583bb7270b66?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60" 
                             class="img-fluid rounded-start" alt="Library Interior">
                    </div>
                    <div class="col-md-6">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="card-title mb-4">Our Story</h2>
                            <p class="card-text">
                                Founded in 1995, our library has been a cornerstone of the community, providing access to knowledge, 
                                resources, and a quiet space for learning and discovery. What started as a small collection of books 
                                has grown into a comprehensive resource center serving thousands of patrons each year.
                            </p>
                            <p class="card-text">
                                Our mission is to foster a love of reading, promote lifelong learning, and provide equal access to 
                                information for all members of our community, regardless of age, background, or economic status.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Our Values -->
            <div class="text-center mb-5">
                <h2 class="mb-4">Our Core Values</h2>
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body p-4">
                                <div class="icon-box bg-primary bg-opacity-10 text-primary rounded-circle mx-auto mb-4" style="width: 80px; height: 80px; display: flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-book" style="font-size: 2rem;"></i>
                                </div>
                                <h5 class="card-title">Knowledge</h5>
                                <p class="card-text text-muted">We believe in the transformative power of knowledge and its ability to change lives.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body p-4">
                                <div class="icon-box bg-success bg-opacity-10 text-success rounded-circle mx-auto mb-4" style="width: 80px; height: 80px; display: flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-people" style="font-size: 2rem;"></i>
                                </div>
                                <h5 class="card-title">Community</h5>
                                <p class="card-text text-muted">We build and strengthen our community through shared learning experiences.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body p-4">
                                <div class="icon-box bg-warning bg-opacity-10 text-warning rounded-circle mx-auto mb-4" style="width: 80px; height: 80px; display: flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-shield-check" style="font-size: 2rem;"></i>
                                </div>
                                <h5 class="card-title">Integrity</h5>
                                <p class="card-text text-muted">We uphold the highest standards of service, ethics, and accountability.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Our Team -->
            <div class="card shadow-sm mb-5">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-5">
                        <h2 class="mb-3">Meet Our Team</h2>
                        <p class="text-muted">Dedicated professionals committed to serving you</p>
                    </div>
                    
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="text-center">
                                <img src="https://randomuser.me/api/portraits/women/45.jpg" class="rounded-circle mb-3" width="150" alt="Team Member">
                                <h5 class="mb-1">Sarah Johnson</h5>
                                <p class="text-muted mb-2">Head Librarian</p>
                                <p class="small text-muted">With over 15 years of experience, Sarah leads our team with passion and dedication.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center">
                                <img src="https://randomuser.me/api/portraits/men/32.jpg" class="rounded-circle mb-3" width="150" alt="Team Member">
                                <h5 class="mb-1">Michael Chen</h5>
                                <p class="text-muted mb-2">Technical Services</p>
                                <p class="small text-muted">Michael manages our digital resources and technology infrastructure.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center">
                                <img src="https://randomuser.me/api/portraits/women/68.jpg" class="rounded-circle mb-3" width="150" alt="Team Member">
                                <h5 class="mb-1">Emily Rodriguez</h5>
                                <p class="text-muted mb-2">Community Outreach</p>
                                <p class="small text-muted">Emily connects the library with schools and community organizations.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Library Stats -->
            <div class="card shadow-sm mb-5">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-5">
                        <h2 class="mb-3">By The Numbers</h2>
                        <p class="text-muted">Our impact in the community</p>
                    </div>
                    
                    <div class="row text-center">
                        <div class="col-md-3 col-6 mb-4">
                            <div class="display-4 fw-bold text-primary">50,000+</div>
                            <p class="text-muted mb-0">Books</p>
                        </div>
                        <div class="col-md-3 col-6 mb-4">
                            <div class="display-4 fw-bold text-success">10,000+</div>
                            <p class="text-muted mb-0">Active Members</p>
                        </div>
                        <div class="col-md-3 col-6 mb-4">
                            <div class="display-4 fw-bold text-warning">100+</div>
                            <p class="text-muted mb-0">Monthly Events</p>
                        </div>
                        <div class="col-md-3 col-6 mb-4">
                            <div class="display-4 fw-bold text-info">25+</div>
                            <p class="text-muted mb-0">Years Serving</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Testimonials -->
            <div class="card shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-5">
                        <h2 class="mb-3">What Our Patrons Say</h2>
                        <p class="text-muted">Hear from our community members</p>
                    </div>
                    
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-body p-4">
                                    <div class="mb-3 text-warning">
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                    </div>
                                    <p class="card-text mb-4">"This library has been a second home for my children. The children's section is wonderful and the staff is incredibly helpful."</p>
                                    <div class="d-flex align-items-center">
                                        <img src="https://randomuser.me/api/portraits/women/33.jpg" class="rounded-circle me-3" width="50" alt="User">
                                        <div>
                                            <h6 class="mb-0">Lisa Thompson</h6>
                                            <small class="text-muted">Parent & Educator</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-body p-4">
                                    <div class="mb-3 text-warning">
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star"></i>
                                    </div>
                                    <p class="card-text mb-4">"The digital resources and online catalog make it so easy to find what I need. I love the convenience of placing holds online."</p>
                                    <div class="d-flex align-items-center">
                                        <img src="https://randomuser.me/api/portraits/men/54.jpg" class="rounded-circle me-3" width="50" alt="User">
                                        <div>
                                            <h6 class="mb-0">David Kim</h6>
                                            <small class="text-muted">College Student</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-body p-4">
                                    <div class="mb-3 text-warning">
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-half"></i>
                                    </div>
                                    <p class="card-text mb-4">"The library's community programs are outstanding. I've attended several author readings and workshops that were incredibly enriching."</p>
                                    <div class="d-flex align-items-center">
                                        <img src="https://randomuser.me/api/portraits/women/72.jpg" class="rounded-circle me-3" width="50" alt="User">
                                        <div>
                                            <h6 class="mb-0">Maria Garcia</h6>
                                            <small class="text-muted">Retired Teacher</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.icon-box {
    transition: transform 0.3s ease;
}
.icon-box:hover {
    transform: translateY(-5px);
}
</style>

<?php include 'includes/footer.php'; ?>
