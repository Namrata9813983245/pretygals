<?php
require_once '../config/db.php';
session_start();

$pageTitle = 'Login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login = trim($_POST['login']);
    $password = $_POST['password'];

    if (empty($login) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $pdo = getConnection();

        // Use two named placeholders for username and email
        $stmt = $pdo->prepare("
            SELECT id, username, email, password, full_name, is_admin 
            FROM users 
            WHERE username = :login1 OR email = :login2
        ");
        $stmt->bindParam(':login1', $login, PDO::PARAM_STR);
        $stmt->bindParam(':login2', $login, PDO::PARAM_STR);
        $stmt->execute();

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['is_admin'] = (bool)$user['is_admin'];

            header('Location: ../index.php');
            exit;
        } else {
            $error = 'Invalid username/email or password.';
        }
    }
}

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">Login</h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label for="login" class="form-label">Username or Email</label>
                        <input type="text" class="form-control" id="login" name="login"
                               value="<?php echo htmlspecialchars($_POST['login'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>

                <div class="text-center mt-3">
                    <p>Don't have an account? <a href="register.php">Register here</a></p>
                </div>

                <div class="text-center mt-3">
                    <small class="text-muted">
                        Demo Admin: username: <strong>admin</strong>, password: <strong>admin123</strong>
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
