<?php
require_once '../config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ../user/login.php');
    exit;
}

$pdo = getConnection();
$pageTitle = 'Add/Edit Product';

$name = $description = $price = $image = $category = $stock = '';
$is_edit = false;

if (isset($_GET['edit'])) {
    $is_edit = true;
    $id = (int) $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        extract($product);
    } else {
        die("Product not found.");
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $category = $_POST['category'];
    $stock = $_POST['stock_quantity'];
    $image = $_FILES['image']['name'];

    // Handle image upload
    if ($image) {
        $targetDir = '../uploads/';
        $targetFile = $targetDir . basename($image);
        move_uploaded_file($_FILES['image']['tmp_name'], $targetFile);
    } else {
        if ($is_edit) {
            $image = $product['image']; // Keep old image
        } else {
            $image = ''; // Default empty
        }
    }

    if ($is_edit) {
        $stmt = $pdo->prepare("UPDATE products SET name = ?, description = ?, price = ?, image = ?, category = ?, stock_quantity = ? WHERE id = ?");
        $stmt->execute([$name, $description, $price, $image, $category, $stock, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, image, category, stock_quantity) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $image, $category, $stock]);
    }

    header("Location: manage_products.php");
    exit;
}

include '../includes/header.php';
?>

<div class="container">
    <h2><?php echo $is_edit ? 'Edit Product' : 'Add New Product'; ?></h2>
    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label>Name</label>
            <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($name); ?>">
        </div>
        <div class="mb-3">
            <label>Description</label>
            <textarea name="description" class="form-control"><?php echo htmlspecialchars($description); ?></textarea>
        </div>
        <div class="mb-3">
            <label>Price ($)</label>
            <input type="number" name="price" step="0.01" class="form-control" required value="<?php echo $price; ?>">
        </div>
        <div class="mb-3">
            <label>Stock Quantity</label>
            <input type="number" name="stock_quantity" class="form-control" required value="<?php echo $stock; ?>">
        </div>
        <div class="mb-3">
            <label>Category</label>
            <input type="text" name="category" class="form-control" required value="<?php echo htmlspecialchars($category); ?>">
        </div>
        <div class="mb-3">
            <label>Image</label>
            <input type="file" name="image" class="form-control">
            <?php if ($is_edit && $product['image']): ?>
                <img src="../uploads/<?php echo $product['image']; ?>" width="100" class="mt-2">
            <?php endif; ?>
        </div>
        <button type="submit" class="btn btn-success"><?php echo $is_edit ? 'Update' : 'Add'; ?> Product</button>
        <a href="manage_products.php" class="btn btn-secondary">Back</a>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
