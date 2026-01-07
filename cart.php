<?php
// File: C:\xampp\htdocs\prettygals\cart.php

session_start(); // Start session at the very beginning
require_once 'config/db.php'; // Correct path from cart.php (which is in root)
$pageTitle = 'Shopping Cart';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    // Pass current page as redirect target so user returns to cart after login
    header('Location: user/login.php?redirect=' . urlencode('cart.php'));
    exit;
}

$user_id = $_SESSION['user_id'];
$pdo = getConnection(); // Get the PDO connection object here once

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json'); // Set header for JSON response

    $action = $_POST['action'];

    try {
        if ($action === 'add') {
            $product_id = (int)$_POST['product_id'];
            $quantity = (int)$_POST['quantity'];

            // Validate input
            if ($product_id <= 0 || $quantity <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid product or quantity']);
                exit;
            }

            // 1. Check product stock
            $stmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE id = :product_id");
            $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
            $stmt->execute();
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                echo json_encode(['success' => false, 'message' => 'Product not found.']);
                exit;
            }

            $available_stock = $product['stock_quantity'];

            // 2. Check if item is already in cart
            $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = :user_id AND product_id = :product_id");
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
            $stmt->execute();
            $existing_cart_item = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing_cart_item) {
                // Item exists, update quantity
                $new_quantity = $existing_cart_item['quantity'] + $quantity;
                if ($new_quantity > $available_stock) {
                    echo json_encode(['success' => false, 'message' => 'Cannot add more items than available stock. Current cart: ' . $existing_cart_item['quantity'] . ', Available: ' . $available_stock]);
                    exit;
                }

                $stmt = $pdo->prepare("UPDATE cart SET quantity = :quantity WHERE id = :cart_item_id AND user_id = :user_id");
                $stmt->bindParam(':quantity', $new_quantity, PDO::PARAM_INT);
                $stmt->bindParam(':cart_item_id', $existing_cart_item['id'], PDO::PARAM_INT);
                $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                $stmt->execute();
            } else {
                // Item does not exist, insert new item
                if ($quantity > $available_stock) {
                    echo json_encode(['success' => false, 'message' => 'Cannot add more items than available stock. Available: ' . $available_stock]);
                    exit;
                }
                $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :quantity)");
                $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
                $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
                $stmt->execute();
            }

            echo json_encode(['success' => true, 'message' => 'Item added to cart successfully.']);
            exit;

        } elseif ($action === 'update') {
            $cart_id = (int)$_POST['cart_id'];
            $quantity = (int)$_POST['quantity'];

            // Validate input
            if ($cart_id <= 0 || $quantity < 0) { // Quantity can be 0 for deletion
                echo json_encode(['success' => false, 'message' => 'Invalid cart item or quantity.']);
                exit;
            }

            if ($quantity === 0) {
                // Quantity 0 means remove from cart
                $stmt = $pdo->prepare("DELETE FROM cart WHERE id = :cart_id AND user_id = :user_id");
                $stmt->bindParam(':cart_id', $cart_id, PDO::PARAM_INT);
                $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                $stmt->execute();
            } else {
                // Check stock before updating
                $stmt = $pdo->prepare("
                    SELECT p.stock_quantity, c.product_id
                    FROM cart c
                    JOIN products p ON c.product_id = p.id
                    WHERE c.id = :cart_id AND c.user_id = :user_id
                ");
                $stmt->bindParam(':cart_id', $cart_id, PDO::PARAM_INT);
                $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                $stmt->execute();
                $item_info = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$item_info) {
                    echo json_encode(['success' => false, 'message' => 'Cart item not found.']);
                    exit;
                }

                if ($quantity > $item_info['stock_quantity']) {
                    echo json_encode(['success' => false, 'message' => 'Not enough stock available for this quantity. Max: ' . $item_info['stock_quantity']]);
                    exit;
                }

                // Update quantity
                $stmt = $pdo->prepare("UPDATE cart SET quantity = :quantity WHERE id = :cart_id AND user_id = :user_id");
                $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
                $stmt->bindParam(':cart_id', $cart_id, PDO::PARAM_INT);
                $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
                $stmt->execute();
            }

            echo json_encode(['success' => true, 'message' => 'Cart updated successfully.']);
            exit;

        } elseif ($action === 'remove') {
            $cart_id = (int)$_POST['cart_id'];

            // Validate input
            if ($cart_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid cart item.']);
                exit;
            }

            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = :cart_id AND user_id = :user_id");
            $stmt->bindParam(':cart_id', $cart_id, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->execute();

            echo json_encode(['success' => true, 'message' => 'Item removed from cart.']);
            exit;
        }

    } catch (PDOException $e) {
        error_log("Cart AJAX error: " . $e->getMessage()); // Log database errors
        echo json_encode(['success' => false, 'message' => 'An internal database error occurred. Please try again.']);
        exit;
    } catch (Exception $e) {
        error_log("Cart general error: " . $e->getMessage()); // Log other errors
        echo json_encode(['success' => false, 'message' => 'An unexpected error occurred.']);
        exit;
    }
}

// --- Fetch cart items for display (GET request or initial page load) ---
$cart_items = [];
$total = 0;

try {
    $stmt = $pdo->prepare("
        SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.price, p.image, p.stock_quantity
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = :user_id
        ORDER BY c.added_at DESC
    ");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate total
    foreach ($cart_items as $item) {
        $total += $item['price'] * $item['quantity'];
    }

} catch (PDOException $e) {
    error_log("Error fetching cart items: " . $e->getMessage());
    // In case of error, cart_items will remain empty and total 0.
    // You might want to display a user-friendly message.
    $errorMessage = "Could not load your cart. Please try again later.";
}


include 'includes/header.php'; // Path is correct as this file is in the root
?>

<div class="container mt-4">
    <h2>Your Shopping Cart</h2>
    <?php if (isset($errorMessage)): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>
        <div class="alert alert-info" role="alert">
            Your cart is empty! <a href="products/index.php" class="alert-link">Start shopping now.</a>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-md-8">
                <?php foreach ($cart_items as $item): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-2">
                                    <?php if ($item['image']): ?>
                                        <img src="uploads/products/<?php echo htmlspecialchars($item['image']); ?>" class="img-fluid rounded" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    <?php else: ?>
                                        <div class="bg-light d-flex align-items-center justify-content-center rounded" style="width: 100px; height: 100px;">
                                            <i class="fas fa-image fa-2x text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-5">
                                    <h5 class="card-title"><a href="products/view.php?id=<?php echo htmlspecialchars($item['product_id']); ?>" class="text-decoration-none text-dark"><?php echo htmlspecialchars($item['name']); ?></a></h5>
                                    <p class="card-text text-muted mb-1">Price: $<?php echo number_format($item['price'], 2); ?></p>
                                    <p class="card-text text-muted mb-0">Subtotal: $<?php echo number_format($item['price'] * $item['quantity'], 2); ?></p>
                                </div>
                                <div class="col-md-3">
                                    <label for="quantity-<?php echo htmlspecialchars($item['cart_id']); ?>" class="form-label visually-hidden">Quantity</label>
                                    <input type="number" 
                                           id="quantity-<?php echo htmlspecialchars($item['cart_id']); ?>" 
                                           value="<?php echo htmlspecialchars($item['quantity']); ?>" 
                                           min="1" 
                                           max="<?php echo htmlspecialchars($item['stock_quantity']); ?>"
                                           class="form-control text-center" 
                                           onchange="updateCartItem(<?php echo htmlspecialchars($item['cart_id']); ?>, this.value)">
                                    <?php if ($item['quantity'] > $item['stock_quantity']): ?>
                                        <small class="text-danger mt-1 d-block">Only <?php echo htmlspecialchars($item['stock_quantity']); ?> in stock!</small>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-2 text-end">
                                    <button class="btn btn-danger btn-sm" onclick="removeCartItem(<?php echo htmlspecialchars($item['cart_id']); ?>)">
                                        <i class="fas fa-trash"></i> Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Order Summary</h5>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Total Items
                                <span class="badge bg-primary rounded-pill"><?php echo count($cart_items); ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Estimated Total
                                <strong>$<?php echo number_format($total, 2); ?></strong>
                            </li>
                        </ul>
                        <div class="d-grid mt-3">
                            <a href="checkout.php" class="btn btn-success btn-lg">Proceed to Checkout</a>
                            <a href="products/index.php" class="btn btn-outline-primary mt-2">Continue Shopping</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function updateCartItem(cartId, newQuantity) {
    // Ensure quantity is a positive integer
    newQuantity = parseInt(newQuantity);
    if (isNaN(newQuantity) || newQuantity < 0) {
        alert('Please enter a valid quantity.');
        location.reload(); // Reload to revert to original quantity
        return;
    }
    
    fetch('cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=update&cart_id=' + cartId + '&quantity=' + newQuantity
    })
    .then(response => {
        const contentType = response.headers.get("content-type");
        if (contentType && contentType.indexOf("application/json") !== -1) {
            return response.json();
        } else {
            return response.text().then(text => { throw new Error(text) });
        }
    })
    .then(data => {
        if (data.success) {
            alert(data.message || 'Cart item quantity updated.');
            location.reload(); // Reload to reflect changes and update total
        } else {
            alert('Error updating cart: ' + (data.message || 'An unknown error occurred.'));
            location.reload(); // Reload to revert to valid state
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        alert('An error occurred while updating the cart. Please check console for details.');
        location.reload(); // Reload on fetch error as well
    });
}

function removeCartItem(cartId) {
    if (!confirm('Are you sure you want to remove this item from your cart?')) {
        return;
    }

    fetch('cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=remove&cart_id=' + cartId
    })
    .then(response => {
        const contentType = response.headers.get("content-type");
        if (contentType && contentType.indexOf("application/json") !== -1) {
            return response.json();
        } else {
            return response.text().then(text => { throw new Error(text) });
        }
    })
    .then(data => {
        if (data.success) {
            alert(data.message || 'Item removed from cart.');
            location.reload(); // Reload to update cart display
        } else {
            alert('Error removing item: ' + (data.message || 'An unknown error occurred.'));
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        alert('An error occurred while removing the item. Please check console for details.');
    });
}
</script>

<?php include 'includes/footer.php'; ?>