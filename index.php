<?php
// C:\xampp\htdocs\prettygals\index.php

// Start session at the very beginning of the main entry script
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include the db.php file which contains the getConnection() PDO function
require_once 'config/db.php'; // Path is correct as this file is in the root

$pageTitle = 'Home'; // Changed to 'Home' as this seems like an index page
include 'includes/header.php'; // This will now correctly use PDO for cart count

$error = '';
$success = '';

// ✅ Fetch featured products using PDO
$featuredProducts = [];
try {
    $pdo = getConnection(); // Get the PDO connection
    $stmt = $pdo->prepare("SELECT * FROM products ORDER BY created_at DESC LIMIT 6");
    $stmt->execute();
    $featuredProducts = $stmt->fetchAll(PDO::FETCH_ASSOC); // Fetch all rows as associative array
} catch (PDOException $e) {
    error_log("Error fetching featured products: " . $e->getMessage());
    $error = "Could not load featured products. Please try again later.";
    // Optionally, you might want to die() here or display a more prominent error
}

?>

<!-- Hero Section -->
<div class="jumbotron jumbotron-fluid bg-primary text-white text-center py-5 mb-4" style="background: linear-gradient(45deg, #e91e63, #f06292);">
    <div class="container">
        <h1 class="display-4">Welcome to PrettyGals</h1>
        <p class="lead">Discover the latest trends in women's fashion</p>
        <a class="btn btn-light btn-lg" href="products/index.php">Shop Now</a>
    </div>
</div>

<?php if ($error): // Display any general errors ?>
    <div class="alert alert-danger" role="alert">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<!-- Featured Products -->
<div class="row">
    <div class="col-12">
        <h2 class="text-center mb-4">Featured Products</h2>
    </div>
</div>

<div class="row">
    <?php if (empty($featuredProducts)): ?>
        <div class="col-12 text-center">
            <p>No featured products found at the moment.</p>
        </div>
    <?php else: ?>
        <?php foreach ($featuredProducts as $product): ?>
            <div class="col-md-4 mb-4">
                <div class="card product-card h-100">
                    <?php if ($product['image']): ?>
                        <img src="uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                             class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>"
                             style="height: 250px; object-fit: cover;">
                    <?php else: ?>
                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 250px;">
                            <i class="fas fa-image fa-3x text-muted"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?></p>
                        <div class="mt-auto">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="h5 text-primary">$<?php echo number_format($product['price'], 2); ?></span>
                                <?php if ($product['stock_quantity'] > 0): ?>
                                    <span class="badge bg-success">In Stock</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Out of Stock</span>
                                <?php endif; ?>
                            </div>
                            <div class="mt-2">
                                <a href="products/view.php?id=<?php echo htmlspecialchars($product['id']); ?>" class="btn btn-primary btn-sm">View Details</a>
                                <?php if (isset($_SESSION['user_id']) && $product['stock_quantity'] > 0): ?>
                                    <button onclick="addToCart(<?php echo htmlspecialchars($product['id']); ?>)" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- About Section -->
<div class="row mt-5">
    <div class="col-md-6">
        <h3>About PrettyGals</h3>
        <p>We are passionate about bringing you the latest in women's fashion. Our carefully curated collection features trendy, high-quality pieces that help you express your unique style.</p>
        <a href="about.php" class="btn btn-outline-primary">Learn More</a>
    </div>
    <div class="col-md-6">
        <h3>Why Choose Us?</h3>
        <ul class="list-unstyled">
            <li class="mb-2"><i class="fas fa-check text-success"></i> High-quality products</li>
            <li class="mb-2"><i class="fas fa-check text-success"></i> Fast shipping</li>
            <li class="mb-2"><i class="fas fa-check text-success"></i> Easy returns</li>
            <li class="mb-2"><i class="fas fa-check text-success"></i> 24/7 customer support</li>
        </ul>
    </div>
</div>

<script>
// This addToCart function is for the front-end to send a request to cart.php
// cart.php will also need to be updated to use PDO!
function addToCart(productId) {
    fetch('cart.php', { // Make sure cart.php is set up to handle this POST request with PDO
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=add&product_id=' + productId + '&quantity=1'
    })
    .then(response => {
        // Check if the response is JSON, otherwise try to parse as text
        const contentType = response.headers.get("content-type");
        if (contentType && contentType.indexOf("application/json") !== -1) {
            return response.json();
        } else {
            // If it's not JSON, it might be a PHP error or plain text
            return response.text().then(text => { throw new Error(text) });
        }
    })
    .then(data => {
        if (data.success) {
            alert('Product added to cart!');
            location.reload(); // Reload to update cart count in header
        } else {
            // Display specific error message from the server if available
            alert('Error: ' + (data.message || 'An unknown error occurred.'));
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        alert('An error occurred while adding the product to cart. Please check console for details.');
    });
}
</script>

<?php include 'includes/footer.php'; ?>