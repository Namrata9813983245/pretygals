<?php
// File: C:\xampp\htdocs\prettygals\order_confirmation.php

session_start();
require_once 'config/db.php';
$pageTitle = 'Order Confirmation';

$order_id = $_SESSION['last_order_id'] ?? null; // Get the order ID from session
unset($_SESSION['last_order_id']); // Clear it from session after retrieval

$order_details = null;
$order_items = [];

if ($order_id) {
    $pdo = getConnection();
    try {
        // Fetch order details
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = :order_id AND user_id = :user_id");
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
        $stmt->execute();
        $order_details = $stmt->fetch(PDO::FETCH_ASSOC);

        // Fetch order items if order details are found
        if ($order_details) {
            $stmt = $pdo->prepare("
                SELECT oi.quantity, oi.price_at_purchase, p.name, p.image
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                WHERE oi.order_id = :order_id
            ");
            $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
            $stmt->execute();
            $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            // Order not found for this user, perhaps direct access
            header('Location: /prettygals/index.php');
            exit;
        }

    } catch (PDOException $e) {
        error_log("Order confirmation error: " . $e->getMessage());
        // Handle error, maybe redirect to a generic error page or show a message
        $order_id = null; // Invalidate order_id to show error message
    }
} else {
    // If no order ID in session, redirect or show message
    header('Location: /prettygals/index.php'); // Redirect if accessed directly without an order
    exit;
}

include 'includes/header.php';
?>

<div class="container mt-4">
    <?php if ($order_id && $order_details): ?>
        <div class="alert alert-success text-center">
            <h4 class="alert-heading">Order Placed Successfully!</h4>
            <p>Thank you for your purchase. Your order #<?php echo htmlspecialchars($order_details['id']); ?> has been placed.</p>
            <hr>
            <p class="mb-0">You will receive an email confirmation shortly.</p>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Order Details</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Order Date:</strong> <?php echo htmlspecialchars(date('M j, Y H:i', strtotime($order_details['order_date']))); ?></p>
                        <p><strong>Total Amount:</strong> $<?php echo htmlspecialchars(number_format($order_details['total_amount'], 2)); ?></p>
                        <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($order_details['payment_method']); ?></p>
                        <p><strong>Status:</strong> <span class="badge bg-info"><?php echo htmlspecialchars(ucfirst($order_details['status'])); ?></span></p>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Shipping Information</h5>
                    </div>
                    <div class="card-body">
                        <p><?php echo htmlspecialchars($order_details['shipping_address']); ?></p>
                        <p><?php echo htmlspecialchars($order_details['city']); ?>, <?php echo htmlspecialchars($order_details['postal_code']); ?></p>
                        <p><?php echo htmlspecialchars($order_details['country']); ?></p>
                        <p>Phone: <?php echo htmlspecialchars($order_details['phone_number']); ?></p>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Items in Order</h5>
                    </div>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($order_items as $item): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="my-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                                    <small class="text-muted">Qty: <?php echo htmlspecialchars($item['quantity']); ?> @ $<?php echo number_format($item['price_at_purchase'], 2); ?> each</small>
                                </div>
                                <span class="text-muted">$<?php echo number_format($item['price_at_purchase'] * $item['quantity'], 2); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">What's Next?</h5>
                        <div class="d-grid gap-2">
                            <a href="/prettygals/user/order.php" class="btn btn-primary">View My Orders</a>
                            <a href="/prettygals/products/index.php" class="btn btn-outline-primary">Continue Shopping</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="alert alert-warning text-center">
            <h4 class="alert-heading">No Order Found!</h4>
            <p>It looks like there's no order to confirm. Please ensure you've completed the checkout process.</p>
            <hr>
            <a href="/prettygals/products/index.php" class="btn btn-primary">Go to Products</a>
            <a href="/prettygals/cart.php" class="btn btn-outline-primary">View Cart</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>