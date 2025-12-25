<?php
/**
 * User Login Page
 * Handles user authentication and session management
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Redirect if already logged in
if (isLoggedIn()) {
    switch ($_SESSION['user_role']) {
        case 'admin':
            redirect('../admin/dashboard.php');
            break;
        case 'seller':
            redirect('../seller/dashboard.php');
            break;
        case 'buyer':
            redirect('../buyer/dashboard.php');
            break;
    }
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if (empty($email)) {
        $errors[] = 'Email is required';
    } elseif (!isValidEmail($email)) {
        $errors[] = 'Invalid email format';
    }

    if (empty($password)) {
        $errors[] = 'Password is required';
    }

    if (empty($errors)) {
        try {
            $pdo = getDBConnection();

            // Get user by email
            $user = fetchOne($pdo, "
                SELECT id, email, password, first_name, last_name, role, is_banned
                FROM users
                WHERE email = ?
            ", [$email]);

            if ($user && password_verify($password, $user['password'])) {
                if ($user['is_banned']) {
                    $errors[] = 'Your account has been banned. Please contact support.';
                } else {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['user_role'] = $user['role'];

                    // Redirect based on role
                    switch ($user['role']) {
                        case 'admin':
                            redirect('../admin/dashboard.php');
                            break;
                        case 'seller':
                            redirect('../seller/dashboard.php');
                            break;
                        case 'buyer':
                            redirect('../buyer/dashboard.php');
                            break;
                        default:
                            $errors[] = 'Invalid user role';
                    }
                }
            } else {
                $errors[] = 'Invalid email or password';
            }
        } catch (Exception $e) {
            $errors[] = 'Login failed. Please try again.';
            error_log("Login error: " . $e->getMessage());
        }
    }
}

include '../includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <h1>Login to <?php echo SITE_NAME; ?></h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo sanitize($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?php echo sanitize($email); ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="btn btn-primary">Login</button>
        </form>

        <p class="auth-links">
            Don't have an account? <a href="register.php">Register here</a>
        </p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
