<?php
require_once '../config/db.php';
session_start();

$product_id = (int)($_GET['id'] ?? 0);

if (!$product_id) {
    header('Location: index.php');
    exit;
}

$pdo = getConnection();
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header('Location: index.php');
    exit;
}

$pageTitle = $product['name'];
include '../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="index.php">Products</a></li>
        <?php if ($product['category']): ?>
            <li class="breadcrumb-item">
                <a href="index.php?category=<?php echo urlencode($product['category']); ?>">
                    <?php echo htmlspecialchars(ucfirst($product['category'])); ?>
                </a>
            </li>
        <?php endif; ?>
        <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['name']); ?></li>
    </ol>
</nav>

<div class="row">
    <div class="col-md-6">
        <?php if ($product['image']): ?>
            <img src="../uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                 class="img-fluid rounded" alt="<?php echo htmlspecialchars($product['name']); ?>"
                 style="width: 100%; max-height: 500px; object-fit: cover;">
        <?php else: ?>
            <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 400px;">
                <i class="fas fa-image fa-5x text-muted"></i>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="col-md-6">
        <h1><?php echo htmlspecialchars($product['name']); ?></h1>
        
        <?php if ($product['category']): ?>
            <p class="text-muted mb-2">
                <i class="fas fa-tag"></i> <?php echo htmlspecialchars(ucfirst($product['category'])); ?>
            </p>
        <?php endif; ?>
        
        <div class="mb-3">
            <span class="h3 text-primary">$<?php echo number_format($product['price'], 2); ?></span>
        </div>
        
        <div class="mb-3">
            <?php if ($product['stock_quantity'] > 0): ?>
                <span class="badge bg-success fs-6">
                    <i class="fas fa-check"></i> In Stock (<?php echo $product['stock_quantity']; ?> available)
                </span>
            <?php else: ?>
                <span class="badge bg-danger fs-6">
                    <i class="fas fa-times"></i> Out of Stock
                </span>
            <?php endif; ?>
        </div>
        
        <div class="mb-4">
            <h5>Description</h5>
            <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
        </div>
        
        <?php if (isset($_SESSION['user_id']) && $product['stock_quantity'] > 0): ?>
            <form id="purchaseForm" class="mb-3">
                <div class="row align-items-end g-2">
                    <div class="col-md-4">
                        <label for="quantity" class="form-label">Quantity</label>
                        <input type="number" class="form-control" id="quantity" name="quantity" 
                               value="1" min="1" max="<?php echo $product['stock_quantity']; ?>">
                    </div>
                    <div class="col-md-8 d-flex gap-2">
                        <button type="submit" id="addToCartBtn" class="btn btn-primary btn-lg flex-grow-1">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                        <button type="button" id="buyNowBtn" class="btn btn-success btn-lg flex-grow-1">
                            <i class="fas fa-bolt"></i> Buy Now
                        </button>
                    </div>
                </div>
            </form>
        <?php elseif (!isset($_SESSION['user_id'])): ?>
            <div class="mb-3">
                <a href="../user/login.php?redirect=products/view.php?id=<?php echo $product['id']; ?>" 
                   class="btn btn-primary btn-lg">
                    <i class="fas fa-sign-in-alt"></i> Login to Purchase
                </a>
            </div>
        <?php endif; ?>
        
        <div class="border-top pt-3">
            <h6>Product Details</h6>
            <ul class="list-unstyled">
                <li><strong>Product ID:</strong> #<?php echo $product['id']; ?></li>
                <li><strong>Category:</strong> <?php echo htmlspecialchars(ucfirst($product['category'] ?? 'Uncategorized')); ?></li>
                <li><strong>Stock:</strong> <?php echo $product['stock_quantity']; ?> units</li>
                <li><strong>Added:</strong> <?php echo date('F j, Y', strtotime($product['created_at'])); ?></li>
            </ul>
        </div>
        
        <div class="mt-4">
            <h6>Share this product</h6>
            <div class="d-flex gap-2">
                <a href="#" class="btn btn-outline-primary btn-sm">
                    <i class="fab fa-facebook-f"></i>
                </a>
                <a href="#" class="btn btn-outline-primary btn-sm">
                    <i class="fab fa-twitter"></i>
                </a>
                <a href="#" class="btn btn-outline-primary btn-sm">
                    <i class="fab fa-pinterest"></i>
                </a>
                <a href="#" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-envelope"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Related Products -->
<div class="mt-5">
    <h4>Related Products</h4>
    <div class="row">
        <?php
        $related_stmt = $pdo->prepare("SELECT * FROM products WHERE category = ? AND id != ? ORDER BY RAND() LIMIT 4");
        $related_stmt->execute([$product['category'], $product['id']]);
        $related_products = $related_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($related_products)) {
            $related_stmt = $pdo->prepare("SELECT * FROM products WHERE id != ? ORDER BY RAND() LIMIT 4");
            $related_stmt->execute([$product['id']]);
            $related_products = $related_stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        ?>
        
        <?php foreach ($related_products as $related): ?>
            <div class="col-md-3 mb-3">
                <div class="card product-card h-100">
                    <?php if ($related['image']): ?>
                        <img src="../uploads/products/<?php echo htmlspecialchars($related['image']); ?>" 
                             class="card-img-top" alt="<?php echo htmlspecialchars($related['name']); ?>"
                             style="height: 200px; object-fit: cover;">
                    <?php else: ?>
                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                            <i class="fas fa-image fa-2x text-muted"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title"><?php echo htmlspecialchars($related['name']); ?></h6>
                        <p class="text-primary h6">$<?php echo number_format($related['price'], 2); ?></p>
                        <div class="mt-auto">
                            <a href="view.php?id=<?php echo $related['id']; ?>" class="btn btn-outline-primary btn-sm">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
document.getElementById('purchaseForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const quantity = document.getElementById('quantity').value;
    const productId = <?php echo $product['id']; ?>;
    
    fetch('../cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=add&product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Product added to cart successfully!');
            // Optionally update cart UI here
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(() => {
        alert('An error occurred while adding the product to cart.');
    });
});

document.getElementById('buyNowBtn')?.addEventListener('click', function() {
    const quantity = document.getElementById('quantity').value;
    const productId = <?php echo $product['id']; ?>;
    
    // Redirect to a checkout page with product and quantity as query params
    window.location.href = `../checkout.php?product_id=${productId}&quantity=${quantity}`;
});
</script>

<?php include '../includes/footer.php'; ?>
