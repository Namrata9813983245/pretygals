<?php
// File: C:\xampp\htdocs\prettygals\admin\products.php

session_start();
require_once __DIR__ . '/../config/db.php'; // Path from admin folder
$pageTitle = 'Manage Products';

// --- Authentication and Authorization Check ---
// IMPORTANT: This ensures only logged-in administrators can access this page.
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ../user/login.php'); // Redirect non-admins or not-logged-in users to login
    exit;
}

$pdo = getConnection(); // Get the PDO database connection object
$error = '';
$success = '';
$editMode = false;
$productData = []; // To store product data if we are in edit mode

// --- Handle Form Submissions (Add/Edit Product) ---
// This block executes when the Add/Update Product form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs from the form
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0; // 0 for new product, >0 for existing
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    // Use filter_var for robust validation and type casting
    $price = filter_var($_POST['price'] ?? 0, FILTER_VALIDATE_FLOAT);
    $stock_quantity = filter_var($_POST['stock_quantity'] ?? 0, FILTER_VALIDATE_INT);

    // Initial form field validation checks
    if (empty($name)) {
        $error = "Product name is required.";
    } elseif (empty($description)) {
        $error = "Product description is required.";
    } elseif ($price === false || $price <= 0) { // Check if filter_var failed or if price is not positive
        $error = "Price must be a positive number.";
    } elseif ($stock_quantity === false || $stock_quantity < 0) { // Check if filter_var failed or if quantity is negative
        $error = "Stock quantity must be a non-negative integer.";
    }

    $image_filename = ''; // Variable to store the new or existing image filename
    $upload_dir = __DIR__ . '/../uploads/products/'; // Target directory for image uploads

    // Create the upload directory if it doesn't exist (useful for first-time setup)
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true); // Create recursively with 0755 permissions
    }

    if (empty($error)) { // Proceed with image handling and DB operations only if initial validation passed
        // --- Handle Image Upload ---
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['image']['tmp_name'];
            $fileName = $_FILES['image']['name'];
            $fileSize = $_FILES['image']['size'];
            $fileType = $_FILES['image']['type'];
            $fileNameCmps = explode(".", $fileName);
            $fileExtension = strtolower(end($fileNameCmps));

            $allowedfileExtensions = ['jpg', 'gif', 'png', 'jpeg'];
            if (in_array($fileExtension, $allowedfileExtensions)) {
                $newFileName = md5(time() . $fileName) . '.' . $fileExtension; // Generate a unique name to prevent collisions
                $dest_path = $upload_dir . $newFileName;

                // Attempt to move the uploaded file to the target directory
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $image_filename = $newFileName; // Store the new filename
                } else {
                    $error = "Failed to move uploaded file. Check directory permissions for `{$upload_dir}`.";
                }
            } else {
                $error = "Invalid file type. Only JPG, JPEG, PNG, GIF are allowed.";
            }
        } elseif ($product_id > 0) { // If editing an existing product and no new image was uploaded
            try {
                // Fetch the existing image filename from the database
                $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
                $stmt->execute([$product_id]);
                $existing_image = $stmt->fetchColumn();
                $image_filename = $existing_image; // Keep the old image filename
            } catch (PDOException $e) {
                error_log("Error fetching existing image for product ID " . $product_id . ": " . $e->getMessage());
                $error = "Error retrieving existing image information from database.";
            }
        }

        // For new products, an image is required. If no image or image upload error, set error.
        if ($product_id === 0 && empty($image_filename) && empty($error)) {
            $error = "Product image is required for new products.";
        }

        // --- Database Operations (INSERT/UPDATE) ---
        if (empty($error)) { // Proceed only if no errors encountered so far
            try {
                if ($product_id > 0) { // Logic for updating an existing product
                    $query = "UPDATE products SET name = ?, description = ?, price = ?, stock_quantity = ?";
                    $params = [$name, $description, $price, $stock_quantity];

                    if ($image_filename && (!isset($existing_image) || $existing_image !== $image_filename)) {
                        // Only update image column if a new image was uploaded
                        // or if the existing image path somehow changed (unlikely with this logic)
                         $query .= ", image = ?";
                         $params[] = $image_filename;
                    }
                    $query .= " WHERE id = ?";
                    $params[] = $product_id;

                    $stmt = $pdo->prepare($query);
                    $stmt->execute($params);
                    $success = "Product updated successfully!";

                    // If a new image was uploaded AND there was an old image, delete the old file
                    if (isset($existing_image) && $existing_image && $existing_image !== $image_filename && file_exists($upload_dir . $existing_image)) {
                        unlink($upload_dir . $existing_image);
                    }
                } else { // Logic for adding a new product
                    $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock_quantity, image) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $description, $price, $stock_quantity, $image_filename]);
                    $success = "Product added successfully!";
                    // Clear form fields after successful addition for a fresh form
                    $name = $description = ''; // Reset only non-numeric values
                    $price = 0; $stock_quantity = 0; // Reset numeric values
                    $_POST = []; // Clear POST data to reset form state (important for image field)
                }
            } catch (PDOException $e) {
                error_log("Product save database error: " . $e->getMessage()); // Log full error
                $error = "A database error occurred while saving the product. Please try again."; // User-friendly message
                // In development, you might append $e->getMessage() for more info.
            }
        }
    }
}

// --- Handle Delete Product Request ---
// This block executes when a "delete" link is clicked
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    try {
        // First, retrieve the image filename associated with the product
        $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
        $stmt->execute([$delete_id]);
        $image_to_delete = $stmt->fetchColumn();

        // Delete the product record from the database
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$delete_id]);

        if ($stmt->rowCount() > 0) { // Check if any row was actually deleted
            $success = "Product deleted successfully!";
            // If an image filename existed and the file exists on the server, delete it
            if ($image_to_delete && file_exists($upload_dir . $image_to_delete)) {
                unlink($upload_dir . $image_to_delete);
            }
        } else {
            $error = "Product not found or could not be deleted (might have been already deleted).";
        }
    } catch (PDOException $e) {
        error_log("Product delete database error: " . $e->getMessage());
        $error = "A database error occurred while deleting the product. Please try again.";
    }
}


// --- Handle Edit Product Request (Populate form for editing) ---
// This block executes when an "edit" link is clicked
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editMode = true;
    $product_id_to_edit = (int)$_GET['edit'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$product_id_to_edit]);
        $productData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$productData) { // If product not found for the given ID
            $error = "Product not found for editing. Please check the ID.";
            $editMode = false; // Revert to "Add New Product" mode
        }
    } catch (PDOException $e) {
        error_log("Product fetch error for edit form: " . $e->getMessage());
        $error = "A database error occurred while loading product details for editing.";
        $editMode = false;
    }
}


// --- Fetch All Products for Listing ---
// This always runs to display the table of products
$products = [];
try {
    $stmt = $pdo->query("SELECT id, name, price, stock_quantity, image FROM products ORDER BY name ASC");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching all products for listing: " . $e->getMessage());
    $error = "Could not load products for display. Please try again later.";
}

// Include the common header for the page's HTML structure
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><?php echo $editMode ? 'Edit Product' : 'Add New Product'; ?></h2>
    <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
</div>

<?php if ($success): // Display success message ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>
<?php if ($error): // Display error message ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<!-- Product Add/Edit Form -->
<div class="card mb-4">
    <div class="card-header">
        <h5><?php echo $editMode ? 'Edit Product' : 'Add New Product'; ?> Details</h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <?php if ($editMode): // Hidden input for product ID when editing ?>
                <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($productData['id']); ?>">
            <?php endif; ?>

            <div class="mb-3">
                <label for="name" class="form-label">Product Name <span class="text-danger">*</span></label>
                <!-- Populate value based on $productData (edit mode) or $_POST (failed submission) -->
                <input type="text" class="form-control" id="name" name="name" 
                       value="<?php echo htmlspecialchars($productData['name'] ?? ($_POST['name'] ?? '')); ?>" required>
            </div>
            <div class="mb-3">
                <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                <textarea class="form-control" id="description" name="description" rows="4" required><?php echo htmlspecialchars($productData['description'] ?? ($_POST['description'] ?? '')); ?></textarea>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="price" class="form-label">Price <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" class="form-control" id="price" name="price" 
                           value="<?php echo htmlspecialchars($productData['price'] ?? ($_POST['price'] ?? '')); ?>" min="0.01" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="stock_quantity" class="form-label">Stock Quantity <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="stock_quantity" name="stock_quantity" 
                           value="<?php echo htmlspecialchars($productData['stock_quantity'] ?? ($_POST['stock_quantity'] ?? '')); ?>" min="0" required>
                </div>
            </div>
            <div class="mb-3">
                <label for="image" class="form-label">Product Image (JPG, PNG, GIF) <?php echo $editMode ? '' : '<span class="text-danger">*</span>'; ?></label>
                <input type="file" class="form-control" id="image" name="image" accept="image/*" <?php echo $editMode ? '' : 'required'; ?>>
                <?php if ($editMode && $productData['image']): // Show current image when editing ?>
                    <div class="mt-2">
                        Current Image: <br>
                        <img src="../uploads/products/<?php echo htmlspecialchars($productData['image']); ?>" alt="Current Product Image" style="max-width: 150px; height: auto;">
                        <small class="text-muted">(Leave blank to keep current image)</small>
                    </div>
                <?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary"><?php echo $editMode ? 'Update Product' : 'Add Product'; ?></button>
            <?php if ($editMode): // Show cancel button when editing ?>
                <a href="products.php" class="btn btn-outline-secondary ms-2">Cancel Edit</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<h2 class="mt-5">All Products</h2>
<?php if (empty($products)): ?>
    <div class="alert alert-info">No products found.</div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($product['id']); ?></td>
                        <td>
                            <?php if ($product['image']): ?>
                                <img src="../uploads/products/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 50px; height: 50px; object-fit: cover;">
                            <?php else: ?>
                                <i class="fas fa-image text-muted fa-2x"></i>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                        <td>$<?php echo htmlspecialchars(number_format($product['price'], 2)); ?></td>
                        <td><?php echo htmlspecialchars($product['stock_quantity']); ?></td>
                        <td>
                            <!-- Edit link -->
                            <a href="products.php?edit=<?php echo htmlspecialchars($product['id']); ?>" class="btn btn-sm btn-info me-2"><i class="fas fa-edit"></i> Edit</a>
                            <!-- Delete link with confirmation -->
                            <a href="products.php?delete=<?php echo htmlspecialchars($product['id']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this product? This action cannot be undone.');"><i class="fas fa-trash"></i> Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>