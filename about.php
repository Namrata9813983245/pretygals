<?php
require_once 'config/db.php';
$pageTitle = 'About Us';
include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <h2>About PrettyGals</h2>
        <p class="lead">Your premier destination for trendy and affordable women's fashion.</p>
        
        <h4>Our Story</h4>
        <p>Founded with a passion for helping women look and feel their best, PrettyGals has been serving fashion-forward customers with high-quality clothing and accessories. We believe that every woman deserves to feel confident and beautiful, regardless of her budget.</p>
        
        <h4>Our Mission</h4>
        <p>To provide stylish, affordable, and high-quality fashion options that empower women to express their unique personalities and feel confident in their own skin.</p>
        
        <h4>What We Offer</h4>
        <ul>
            <li>Trendy dresses for every occasion</li>
            <li>Comfortable and stylish tops</li>
            <li>Quality bottoms and jeans</li>
            <li>Seasonal collections</li>
            <li>Affordable luxury fashion</li>
        </ul>
        
        <h4>Why Choose PrettyGals?</h4>
        <div class="row mt-3">
            <div class="col-md-6">
                <div class="d-flex mb-3">
                    <div class="me-3">
                        <i class="fas fa-medal fa-2x text-primary"></i>
                    </div>
                    <div>
                        <h6>Quality Guarantee</h6>
                        <p class="mb-0">We carefully select each item to ensure the highest quality standards.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="d-flex mb-3">
                    <div class="me-3">
                        <i class="fas fa-shipping-fast fa-2x text-primary"></i>
                    </div>
                    <div>
                        <h6>Fast Shipping</h6>
                        <p class="mb-0">Quick and reliable delivery to get your fashion finds to you fast.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="d-flex mb-3">
                    <div class="me-3">
                        <i class="fas fa-undo fa-2x text-primary"></i>
                    </div>
                    <div>
                        <h6>Easy Returns</h6>
                        <p class="mb-0">Not satisfied? Return items within 30 days for a full refund.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="d-flex mb-3">
                    <div class="me-3">
                        <i class="fas fa-headset fa-2x text-primary"></i>
                    </div>
                    <div>
                        <h6>Customer Support</h6>
                        <p class="mb-0">Our friendly team is here to help you 24/7.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5>Contact Information</h5>
            </div>
            <div class="card-body">
                <p><i class="fas fa-map-marker-alt text-primary"></i> <strong>Address:</strong><br>
                123 Fashion Street<br>
                Style City, SC 12345</p>
                
                <p><i class="fas fa-phone text-primary"></i> <strong>Phone:</strong><br>
                +1 (555) 123-4567</p>
                
                <p><i class="fas fa-envelope text-primary"></i> <strong>Email:</strong><br>
                info@prettygals.com</p>
                
                <p><i class="fas fa-clock text-primary"></i> <strong>Business Hours:</strong><br>
                Monday - Friday: 9AM - 6PM<br>
                Saturday: 10AM - 4PM<br>
                Sunday: Closed</p>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5>Follow Us</h5>
            </div>
            <div class="card-body text-center">
                <a href="#" class="btn btn-outline-primary me-2">
                    <i class="fab fa-facebook-f"></i>
                </a>
                <a href="#" class="btn btn-outline-primary me-2">
                    <i class="fab fa-instagram"></i>
                </a>
                <a href="#" class="btn btn-outline-primary me-2">
                    <i class="fab fa-twitter"></i>
                </a>
                <a href="#" class="btn btn-outline-primary">
                    <i class="fab fa-pinterest"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>