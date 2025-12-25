<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/main.js" defer></script>
</head>
<body>
    <header class="site-header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1><a href="../index.php"><?php echo SITE_NAME; ?></a></h1>
                </div>
                <nav class="main-nav">
                    <?php if (isLoggedIn()): ?>
                        <span class="welcome-user">Welcome, <?php echo sanitize($_SESSION['user_name']); ?>!</span>
                        <a href="../auth/logout.php" class="btn btn-secondary">Logout</a>
                    <?php else: ?>
                        <a href="../auth/login.php" class="btn btn-primary">Login</a>
                        <a href="../auth/register.php" class="btn btn-secondary">Register</a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
    </header>

    <main class="main-content-wrapper">
