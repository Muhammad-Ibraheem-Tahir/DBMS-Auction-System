<?php
/**
 * User Registration Page
 * Handles new user registration with validation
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
$success = '';
$formData = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'role' => 'buyer'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'first_name' => sanitize($_POST['first_name'] ?? ''),
        'last_name' => sanitize($_POST['last_name'] ?? ''),
        'email' => sanitize($_POST['email'] ?? ''),
        'role' => sanitize($_POST['role'] ?? 'buyer')
    ];
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($formData['first_name'])) {
        $errors[] = 'First name is required';
    }

    if (empty($formData['last_name'])) {
        $errors[] = 'Last name is required';
    }

    if (empty($formData['email'])) {
        $errors[] = 'Email is required';
    } elseif (!isValidEmail($formData['email'])) {
        $errors[] = 'Invalid email format';
    }

    if (empty($password)) {
        $errors[] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match';
    }

    if (!in_array($formData['role'], ['buyer', 'seller'])) {
        $errors[] = 'Invalid role selected';
    }

    if (empty($errors)) {
        try {
            $pdo = getDBConnection();

            // Check if email already exists
            $existingUser = fetchOne($pdo, "SELECT id FROM users WHERE email = ?", [$formData['email']]);
            if ($existingUser) {
                $errors[] = 'Email address is already registered';
            } else {
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // Insert new user
                executeQuery($pdo, "
                    INSERT INTO users (email, password, first_name, last_name, role)
                    VALUES (?, ?, ?, ?, ?)
                ", [
                    $formData['email'],
                    $hashedPassword,
                    $formData['first_name'],
                    $formData['last_name'],
                    $formData['role']
                ]);

                $success = 'Registration successful! You can now login.';
                $formData = ['first_name' => '', 'last_name' => '', 'email' => '', 'role' => 'buyer'];
            }
        } catch (Exception $e) {
            $errors[] = 'Registration failed. Please try again.';
            error_log("Registration error: " . $e->getMessage());
        }
    }
}

include '../includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <h1>Register for <?php echo SITE_NAME; ?></h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo sanitize($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo sanitize($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <label for="first_name">First Name</label>
                <input type="text" id="first_name" name="first_name" value="<?php echo sanitize($formData['first_name']); ?>" required>
            </div>

            <div class="form-group">
                <label for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" value="<?php echo sanitize($formData['last_name']); ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?php echo sanitize($formData['email']); ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>

            <div class="form-group">
                <label for="role">I want to:</label>
                <select id="role" name="role" required>
                    <option value="buyer" <?php echo $formData['role'] === 'buyer' ? 'selected' : ''; ?>>Buy items (Buyer)</option>
                    <option value="seller" <?php echo $formData['role'] === 'seller' ? 'selected' : ''; ?>>Sell items (Seller)</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Register</button>
        </form>

        <p class="auth-links">
            Already have an account? <a href="login.php">Login here</a>
        </p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
