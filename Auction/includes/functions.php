<?php
/**
 * Helper Functions for Auction System
 * Contains utility functions for authentication, validation, formatting, and more
 */

/**
 * Check if user is logged in
 * @return bool True if logged in, false otherwise
 */
function isLoggedIn() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Sanitize input for safe output
 * @param string $input Input string
 * @return string Sanitized string
 */
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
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
 * Format currency
 * @param float $amount Amount to format
 * @return string Formatted currency string
 */
function formatCurrency($amount) {
    return '$' . number_format((float)$amount, 2);
}

/**
 * Get time remaining until end time
 * @param string $endTime End time in Y-m-d H:i:s format
 * @return string Time remaining string
 */
function getTimeRemaining($endTime) {
    $now = new DateTime();
    $end = new DateTime($endTime);
    $interval = $now->diff($end);

    if ($interval->invert) {
        return 'Ended';
    }

    if ($interval->days > 0) {
        return $interval->days . 'd ' . $interval->h . 'h ' . $interval->i . 'm';
    } elseif ($interval->h > 0) {
        return $interval->h . 'h ' . $interval->i . 'm';
    } else {
        return $interval->i . 'm ' . $interval->s . 's';
    }
}

/**
 * Check if auction is active
 * @param string $startTime Start time
 * @param string $endTime End time
 * @return bool True if active
 */
function isAuctionActive($startTime, $endTime) {
    $now = date('Y-m-d H:i:s');
    return $now >= $startTime && $now <= $endTime;
}

/**
 * Log admin action
 * @param PDO $pdo Database connection
 * @param int $adminId Admin user ID
 * @param string $action Action performed
 * @param string $details Additional details
 */
function logAdminAction($pdo, $adminId, $action, $details) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    executeQuery($pdo, "
        INSERT INTO admin_logs (admin_id, action, details, ip_address, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ", [$adminId, $action, $details, $ip]);
}

/**
 * Generate CSRF token
 * @return string CSRF token
 */
function generateCSRFToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 * @param string $token Token to validate
 * @return bool True if valid
 */
function validateCSRFToken($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Validate email format
 * @param string $email Email to validate
 * @return bool True if valid
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Get current user ID
 * @return int|null User ID or null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 * @return string|null User role or null
 */
function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? null;
}
?>
