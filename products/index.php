<?php
session_start();
require_once '../config/db.php'; // Adjust path as needed

$pdo = getConnection();

// Get filter parameters
$category = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'name';

// Allowed sorting options
$allowed_sorts = [
    'name' => 'ORDER BY name ASC',
    'price_low' => 'ORDER BY price ASC',
    'price_high' => 'ORDER BY price DESC',
    'newest' => 'ORDER BY created_at DESC'
];

// Fixed categories for special filtering
$fixed_categories = ['Pant', 'Skirt', 'Top'];

$where_conditions = [];
$params = [];

if ($category) {
    if (in_array(ucfirst($category), $fixed_categories)) {
        // For Pant, Skirt, Top: filter by category OR name contains category
        $where_conditions[] = "(category = ? OR name LIKE ?)";
        $params[] = $category;
        $params[] = '%' . $category . '%';
    } else {
        // For other categories: filter by category only
        $where_conditions[] = "category = ?";
        $params[] = $category;
    }
}

if ($search) {
    $where_conditions[] = "(name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
$order_clause = $allowed_sorts[$sort] ?? $allowed_sorts['name'];

$sql = "SELECT * FROM products $where_clause $order_clause";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Get categories
$categories_stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL ORDER BY category");
$categories = $categories_stmt->fetchAll(PDO::FETCH_COLUMN);

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2>Products</h2>
    </div>
    <div class="col-md-4">
        <form method="GET" class="d-flex">
            <input type="text" class="form-control" name="search" placeholder="Search products..." 
                   value="<?php echo htmlspecialchars($search); ?>">
            <button class="btn btn-outline-primary ms-2" type="submit">
                <i class="fas fa-search"></i>
            </button>
        </form>
    </div>
</div>

<!-- Filters and Sorting -->
<div class="row mb-4">
    <!-- Category Filter Buttons -->
    <div class="col-md-6">
        <div class="d-flex gap-2 flex-wrap">
            <?php
            // Fixed categories you want to show explicitly
            $fixed_categories = ['Pant', 'Skirt', 'Top'];

            // Show "All Categories" button, preserving search query if any
            ?>
            <a href="index.php<?php echo $search ? '?search=' . urlencode($search) : ''; ?>" 
               class="btn btn-sm <?php echo !$category ? 'btn-primary' : 'btn-outline-primary'; ?>">
                All Categories
            </a>

            <?php
            // Show fixed categories
            foreach ($fixed_categories as $fixed_cat):
                // Highlight if currently selected category matches (case-insensitive)
                $isActive = (strcasecmp($category, $fixed_cat) === 0);
            ?>
                <a href="index.php?category=<?php echo urlencode($fixed_cat); ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                   class="btn btn-sm <?php echo $isActive ? 'btn-primary' : 'btn-outline-primary'; ?>">
                    <?php echo htmlspecialchars($fixed_cat); ?>
                </a>
            <?php endforeach; ?>

            <?php
            // Optional: Show dynamic categories from DB (if you want to keep them)
            foreach ($categories as $cat):
                // Skip if this category is already in fixed categories (avoid duplicates)
                if (in_array(ucfirst($cat), $fixed_categories, true)) continue;

                $isActive = ($category === $cat);
            ?>
                <a href="index.php?category=<?php echo urlencode($cat); ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                   class="btn btn-sm <?php echo $isActive ? 'btn-primary' : 'btn-outline-primary'; ?>">
                    <?php echo htmlspecialchars(ucfirst($cat)); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Sorting Dropdown -->
    <div class="col-md-6">
        <form method="GET" class="d-flex justify-content-end">
            <?php if ($category): ?>
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
            <?php endif; ?>
            <?php if ($search): ?>
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
            <?php endif; ?>
            <select name="sort" class="form-select w-auto" onchange="this.form.submit()">
                <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name (A-Z)</option>
                <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price (Low to High)</option>
                <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price (High to Low)</option>
                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
            </select>
        </form>
    </div>
</div>

<!-- Products Grid -->
<?php if (empty($products)): ?>
    <div class="text-center py-5">
        <i class="fas fa-search fa-3x text-muted mb-3"></i>
        <h4>No products found</h4>
        <p>Try adjusting your search or filter criteria.</p>
        <a href="index.php" class="btn btn-primary">View All Products</a>
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($products as $product): ?>
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card product-card h-100">
                    <?php if ($product['image']): ?>
                        <img src="../uploads/products/<?php echo htmlspecialchars($product['image']); ?>" 
                             class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>"
                             style="height: 250px; object-fit: cover;">
                    <?php else: ?>
                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 250px;">
                            <i class="fas fa-image fa-3x text-muted"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                        <p class="card-text text-muted small"><?php echo htmlspecialchars(mb_strimwidth($product['description'], 0, 80, '...')); ?></p>
                        
                        <?php if ($product['category']): ?>
                            <small class="text-muted mb-2">
                                <i class="fas fa-tag"></i> <?php echo htmlspecialchars(ucfirst($product['category'])); ?>
                            </small>
                        <?php endif; ?>
                        
                        <div class="mt-auto">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="h5 text-primary mb-0">$<?php echo number_format($product['price'], 2); ?></span>
                                <?php if ($product['stock_quantity'] > 0): ?>
                                    <span class="badge bg-success">In Stock (<?php echo $product['stock_quantity']; ?>)</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Out of Stock</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <a href="view.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <?php if (isset($_SESSION['user_id']) && $product['stock_quantity'] > 0): ?>
                                    <button onclick="addToCart(<?php echo $product['id']; ?>)" class="btn btn-primary btn-sm">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                <?php elseif (!isset($_SESSION['user_id'])): ?>
                                    <a href="../user/login.php" class="btn btn-primary btn-sm">
                                        <i class="fas fa-sign-in-alt"></i> Login to Buy
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
function addToCart(productId) {
    fetch('../cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            action: 'add',
            product_id: productId,
            quantity: 1
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Product added to cart!');
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Something went wrong while adding the product to the cart.');
    });
}
</script>

<?php include '../includes/footer.php'; ?>
