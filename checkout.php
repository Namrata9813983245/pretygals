<?php
// File: C:\xampp\htdocs\prettygals\checkout.php

session_start();
require_once 'config/db.php'; // Correct path from root
$pageTitle = 'Checkout';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /prettygals/user/login.php?redirect=' . urlencode('checkout.php'));
    exit;
}

$user_id = $_SESSION['user_id'];
$pdo = getConnection();
$error = '';
$success = '';
$cart_items = [];
$total = 0;

// --- Fetch Cart Items ---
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

    // Calculate total and check for empty cart
    if (empty($cart_items)) {
        header('Location: /prettygals/cart.php'); // Redirect to cart if empty
        exit;
    }

    foreach ($cart_items as $item) {
        // Crucial: Re-check stock before checkout!
        if ($item['quantity'] > $item['stock_quantity']) {
            $_SESSION['checkout_error'] = "One or more items in your cart (e.g., " . htmlspecialchars($item['name']) . ") exceed available stock. Please adjust quantities in your cart.";
            header('Location: /prettygals/cart.php');
            exit;
        }
        $total += $item['price'] * $item['quantity'];
    }

} catch (PDOException $e) {
    error_log("Checkout: Error fetching cart items: " . $e->getMessage());
    $error = "Could not load your cart items for checkout. Please try again.";
}


// --- Handle Checkout Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';

    // Basic validation for shipping details
    if (empty($shipping_address) || empty($city) || empty($postal_code) || empty($country) || empty($phone_number) || empty($payment_method)) {
        $error = "Please fill in all shipping and payment details.";
    } elseif ($payment_method !== 'COD' && $payment_method !== 'Online Payment') {
        $error = "Invalid payment method selected.";
    } else {
        try {
            // Start a transaction for atomicity
            $pdo->beginTransaction();

            // 1. Insert into orders table
            $stmt = $pdo->prepare("
                INSERT INTO orders (user_id, total_amount, status, payment_method, shipping_address, city, postal_code, country, phone_number, order_date)
                VALUES (:user_id, :total_amount, :status, :payment_method, :shipping_address, :city, :postal_code, :country, :phone_number, NOW())
            ");
            $order_status = 'pending'; // Initial status for new orders
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindParam(':total_amount', $total); // PDO handles float
            $stmt->bindParam(':status', $order_status, PDO::PARAM_STR);
            $stmt->bindParam(':payment_method', $payment_method, PDO::PARAM_STR);
            $stmt->bindParam(':shipping_address', $shipping_address, PDO::PARAM_STR);
            $stmt->bindParam(':city', $city, PDO::PARAM_STR);
            $stmt->bindParam(':postal_code', $postal_code, PDO::PARAM_STR);
            $stmt->bindParam(':country', $country, PDO::PARAM_STR);
            $stmt->bindParam(':phone_number', $phone_number, PDO::PARAM_STR);
            $stmt->execute();

            $order_id = $pdo->lastInsertId(); // Get the ID of the newly created order

            // 2. Insert into order_items table and update product stock
            $stmt_item = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, price_at_purchase)
                VALUES (:order_id, :product_id, :quantity, :price_at_purchase)
            ");
            $stmt_update_stock = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - :quantity WHERE id = :product_id AND stock_quantity >= :quantity");

            foreach ($cart_items as $item) {
                // Insert item into order_items
                $stmt_item->bindParam(':order_id', $order_id, PDO::PARAM_INT);
                $stmt_item->bindParam(':product_id', $item['product_id'], PDO::PARAM_INT);
                $stmt_item->bindParam(':quantity', $item['quantity'], PDO::PARAM_INT);
                $stmt_item->bindParam(':price_at_purchase', $item['price']); // Store price at time of purchase
                $stmt_item->execute();

                // Update product stock
                $stmt_update_stock->bindParam(':quantity', $item['quantity'], PDO::PARAM_INT);
                $stmt_update_stock->bindParam(':product_id', $item['product_id'], PDO::PARAM_INT);
                $stmt_update_stock->bindParam(':quantity', $item['quantity'], PDO::PARAM_INT); // Bind again for WHERE clause
                $stmt_update_stock->execute();

                // Check if stock update actually happened (could fail if stock became insufficient in between)
                if ($stmt_update_stock->rowCount() === 0) {
                    throw new Exception("Stock update failed for product ID " . $item['product_id'] . ". Insufficient stock.");
                }
            }

            // 3. Clear the user's cart
            $stmt_clear_cart = $pdo->prepare("DELETE FROM cart WHERE user_id = :user_id");
            $stmt_clear_cart->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt_clear_cart->execute();

            $pdo->commit(); // Commit the transaction if all steps succeed

            $_SESSION['last_order_id'] = $order_id; // Store order ID for confirmation page
            header('Location: /prettygals/order_confirmation.php'); // Redirect to confirmation page
            exit;

        } catch (Exception $e) {
            $pdo->rollBack(); // Rollback transaction on any error
            error_log("Checkout process error: " . $e->getMessage());
            $error = "An error occurred during checkout: " . htmlspecialchars($e->getMessage()) . ". Please try again.";
            // In production, the message should be more generic like "An error occurred. Please contact support."
        }
    }
}

// Default values for form (can be pre-filled from user profile if available)
$shipping_address = $_POST['shipping_address'] ?? '';
$city = $_POST['city'] ?? '';
$postal_code = $_POST['postal_code'] ?? '';
$country = $_POST['country'] ?? '';
$phone_number = $_POST['phone_number'] ?? '';
$payment_method = $_POST['payment_method'] ?? 'COD'; // Default to COD

include 'includes/header.php';
?>

<div class="container mt-4">
    <h2>Checkout</h2>

    <?php if ($error): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-7 order-md-1">
            <h4 class="mb-3">Shipping Address</h4>
            <form method="POST">
                <div class="mb-3">
                    <label for="shipping_address" class="form-label">Address</label>
                    <input type="text" class="form-control" id="shipping_address" name="shipping_address" value="<?php echo htmlspecialchars($shipping_address); ?>" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="city" class="form-label">City</label>
                        <input type="text" class="form-control" id="city" name="city" value="<?php echo htmlspecialchars($city); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="postal_code" class="form-label">Postal Code</label>
                        <input type="text" class="form-control" id="postal_code" name="postal_code" value="<?php echo htmlspecialchars($postal_code); ?>" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="country" class="form-label">Country</label>
                    <input type="text" class="form-control" id="country" name="country" value="<?php echo htmlspecialchars($country); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="phone_number" class="form-label">Phone Number</label>
                    <input type="text" class="form-control" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($phone_number); ?>" required>
                </div>

                <h4 class="mb-3">Payment Method</h4>
                <div class="my-3">
                    <div class="form-check">
                        <input id="cod" name="payment_method" type="radio" class="form-check-input" value="COD" <?php echo ($payment_method === 'COD') ? 'checked' : ''; ?> required>
                        <label class="form-check-label" for="cod">Cash on Delivery (COD)</label>
                    </div>
                    <div class="form-check">
                        <input id="online_payment" name="payment_method" type="radio" class="form-check-input" value="Online Payment" <?php echo ($payment_method === 'Online Payment') ? 'checked' : ''; ?> disabled>
                        <label class="form-check-label" for="online_payment">Online Payment (Coming Soon!)</label>
                    </div>
                </div>
                
                <hr class="mb-4">
                <button class="btn btn-primary btn-lg btn-block" type="submit">Place Order</button>
            </form>
        </div>

        <div class="col-md-5 order-md-2 mb-4">
            <h4 class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted">Your Cart</span>
                <span class="badge bg-primary rounded-pill"><?php echo count($cart_items); ?></span>
            </h4>
            <ul class="list-group mb-3">
                <?php foreach ($cart_items as $item): ?>
                    <li class="list-group-item d-flex justify-content-between lh-condensed">
                        <div>
                            <h6 class="my-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                            <small class="text-muted">Quantity: <?php echo htmlspecialchars($item['quantity']); ?></small><br>
                            <small class="text-muted">Price: $<?php echo number_format($item['price'], 2); ?></small>
                        </div>
                        <span class="text-muted">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                    </li>
                <?php endforeach; ?>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Total (USD)</span>
                    <strong>$<?php echo number_format($total, 2); ?></strong>
                </li>
            </ul>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>