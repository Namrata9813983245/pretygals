<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' : ''; ?>PrettyGals</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .navbar-brand {
            font-weight: bold;
            color: #e91e63 !important;
        }
        .btn-primary {
            background-color: #e91e63;
            border-color: #e91e63;
        }
        .btn-primary:hover {
            background-color: #c2185b;
            border-color: #c2185b;
        }
        .cart-count {
            background-color: #e91e63;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            position: absolute;
            top: -5px;
            right: -5px;
        }
        .product-card {
            transition: transform 0.2s;
        }
        .product-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-crown"></i> PrettyGals
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products/index.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">About</a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <?php 
                    // Make sure session is started before accessing $_SESSION
                    // Ideally, session_start() should be at the very top of your entry script (e.g., login.php, index.php)
                    // If you haven't started it yet, uncomment the line below.
                    // if (session_status() == PHP_SESSION_NONE) {
                    //     session_start();
                    // }

                    if (isset($_SESSION['user_id'])): 
                    ?>
                        <li class="nav-item">
                            <a class="nav-link position-relative" href="cart.php">
                                <i class="fas fa-shopping-cart"></i> Cart
                                <?php
                                // Include db.php which now contains the getConnection() function
                                // This path is correct relative to header.php's location
                                require_once __DIR__ . '/../config/db.php';
                                
                                $cartCount = 0; // Initialize cartCount to 0
                                try {
                                    $pdo = getConnection(); // Get the PDO connection object
                                    $stmt = $pdo->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = :user_id");
                                    $stmt->bindParam(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
                                    $stmt->execute();
                                    $result = $stmt->fetchColumn();
                                    $cartCount = $result !== false ? (int)$result : 0; // Ensure it's an integer or 0
                                } catch (PDOException $e) {
                                    // Log the error but don't show it to the user in production
                                    error_log("Cart count error: " . $e->getMessage());
                                    // Optionally, handle error gracefully (e.g., set cartCount to 0, show a message)
                                }
                                
                                if ($cartCount > 0):
                                ?>
                                    <span class="cart-count"><?php echo $cartCount; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="user/profile.php">Profile</a></li>
                                <li><a class="dropdown-item" href="user/order.php">My Orders</a></li>
                                <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="admin/index.php">Admin Panel</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="user/logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/prettygals/user/login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/prettygals/user/register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <div class="container mt-4">