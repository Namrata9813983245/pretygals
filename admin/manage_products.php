<?php
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ../user/login.php');
    exit;
}

$pdo = getConnection();

// Delete product if requested
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: manage_products.php");
    exit;
}

// Fetch all products
$stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Manage Products';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Manage Products</h2>
    <a href="add_product.php" class="btn btn-primary">Add Product</a>
</div>

<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>#</th>
            <th>Name</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Category</th>
            <th>Image</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($products as $product): ?>
        <tr>
            <td><?php echo $product['id']; ?></td>
            <td><?php echo htmlspecialchars($product['name']); ?></td>
            <td>$<?php echo number_format($product['price'], 2); ?></td>
            <td><?php echo $product['stock_quantity']; ?></td>
            <td><?php echo htmlspecialchars($product['category']); ?></td>
            <td><img src="../uploads/<?php echo $product['image']; ?>" width="60"></td>
            <td>
                <a href="add_product.php?edit=<?php echo $product['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                <a href="?delete=<?php echo $product['id']; ?>" class="btn btn-sm btn-danger"
                   onclick="return confirm('Are you sure to delete this product?');">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include '../includes/footer.php'; ?>
