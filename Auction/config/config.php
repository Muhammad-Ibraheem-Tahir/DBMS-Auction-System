<?php
/**
 * Application Configuration Constants
 * Site-wide settings and helper functions
 */

// Site configuration
define('SITE_NAME', 'Real-Time Auction System');
define('SITE_URL', 'http://localhost/auction'); // Adjust for your setup
define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);

// Session configuration
define('SESSION_LIFETIME', 3600); // 1 hour

// Pagination
define('ITEMS_PER_PAGE', 10);

// Auction settings
define('AUCTION_REFRESH_INTERVAL', 5000); // 5 seconds for AJAX polling
define('CHAT_REFRESH_INTERVAL', 3000); // 3 seconds for chat polling

/**
 * Check if user is logged in
 * @return bool True if logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Redirect to a URL
 * @param string $url URL to redirect to
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

/**
 * Sanitize input data
 * @param string $data Input data
 * @return string Sanitized data
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email format
 * @param string $email Email address
 * @return bool True if valid
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Format currency
 * @param float $amount Amount
 * @return string Formatted currency
 */
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

/**
 * Get time remaining for auction
 * @param string $endTime End time
 * @return string Time remaining
 */
function getTimeRemaining($endTime) {
    $now = new DateTime();
    $end = new DateTime($endTime);
    $interval = $now->diff($end);

    if ($interval->invert) {
        return 'Ended';
    }

    if ($interval->days > 0) {
        return $interval->days . 'd ' . $interval->h . 'h';
    } elseif ($interval->h > 0) {
        return $interval->h . 'h ' . $interval->i . 'm';
    } elseif ($interval->i > 0) {
        return $interval->i . 'm ' . $interval->s . 's';
    } else {
        return $interval->s . 's';
    }
}

/**
 * Log admin action
 * @param PDO $pdo Database connection
 * @param int $adminId Admin ID
 * @param string $action Action performed
 * @param string $details Action details
 */
function logAdminAction($pdo, $adminId, $action, $details = '') {
    try {
        executeQuery($pdo, "
            INSERT INTO admin_logs (admin_id, action, details, ip_address)
            VALUES (?, ?, ?, ?)
        ", [$adminId, $action, $details, $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Exception $e) {
        error_log("Failed to log admin action: " . $e->getMessage());
    }
}

/**
 * Check if auction is active
 * @param string $startTime Start time
 * @param string $endTime End time
 * @return bool True if active
 */
function isAuctionActive($startTime, $endTime) {
    $now = new DateTime();
    $start = new DateTime($startTime);
    $end = new DateTime($endTime);

    return $now >= $start && $now <= $end;
}

/**
 * Get user role badge class
 * @param string $role User role
 * @return string CSS class
 */
function getRoleBadgeClass($role) {
    switch ($role) {
        case 'admin':
            return 'role-admin';
        case 'seller':
            return 'role-seller';
        case 'buyer':
            return 'role-buyer';
        default:
            return 'role-default';
    }
}

/**
 * Generate random string
 * @param int $length Length of string
 * @return string Random string
 */
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}
?>
