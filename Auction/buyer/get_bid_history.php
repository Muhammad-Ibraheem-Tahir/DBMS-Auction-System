<?php
/**
 * Get Bid History API - For Auction Details Page
 * Returns list of bids for an auction with user names and timestamps
 * Used for displaying bid history in real-time
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Security: Check if user is logged in
if (!isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

header('Content-Type: application/json');

$auction_id = (int)($_GET['id'] ?? 0);

if ($auction_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid auction ID.']);
    exit;
}

try {
    $pdo = getDBConnection();

    // Fetch bids with user info, ordered by time DESC (newest first)
    $bids = fetchAll($pdo, "
        SELECT b.id, b.amount, b.bid_time, u.first_name, u.last_name, u.role
        FROM bids b
        JOIN users u ON b.user_id = u.id
        WHERE b.auction_id = ?
        ORDER BY b.bid_time DESC
        LIMIT 50  -- Limit for performance
    ", [$auction_id]);

    // Format for JS
    $formattedBids = array_map(function($bid) {
        return [
            'id' => (int)$bid['id'],
            'amount' => (float)$bid['amount'],
            'bid_time' => $bid['bid_time'],
            'user_name' => sanitize($bid['first_name'] . ' ' . $bid['last_name']),
            'role' => $bid['role']
        ];
    }, $bids);

    echo json_encode([
        'success' => true,
        'bids' => $formattedBids,
        'total' => count($bids)
    ]);

} catch (Exception $e) {
    error_log("Bid history error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load bid history.']);
}
?>
