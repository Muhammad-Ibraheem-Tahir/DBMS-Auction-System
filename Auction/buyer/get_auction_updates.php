<?php
/**
 * Get Auction Updates API - Real-Time Polling Endpoint
 * Returns current auction state for AJAX updates (price, bids, time, status)
 * Used for live bidding without page reload
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Security: Check if user is logged in (buyer or seller)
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

    // Fetch auction details
    $auction = fetchOne($pdo, "
        SELECT a.id, a.title, a.current_price, a.bid_increment, a.status, a.end_time,
               u.first_name, u.last_name as seller_name,
               (SELECT COUNT(*) FROM bids b WHERE b.auction_id = a.id) as bid_count,
               (SELECT b.amount FROM bids b WHERE b.auction_id = a.id ORDER BY b.amount DESC LIMIT 1) as highest_bid
        FROM auctions a
        JOIN users u ON a.seller_id = u.id
        WHERE a.id = ?
    ", [$auction_id]);

    if (!$auction) {
        echo json_encode(['success' => false, 'message' => 'Auction not found.']);
        exit;
    }

    $now = new DateTime();
    $end = new DateTime($auction['end_time']);
    $ended = $now > $end;

    // Calculate time remaining
    $time_remaining = getTimeRemaining($auction['end_time']);

    // Get highest bidder name (if bid exists)
    $highest_bidder_name = '';
    if ($auction['highest_bid'] > $auction['base_price']) {
        $highestBidder = fetchOne($pdo, "
            SELECT u.first_name, u.last_name
            FROM bids b
            JOIN users u ON b.user_id = u.id
            WHERE b.auction_id = ? AND b.amount = ?
            ORDER BY b.bid_time DESC
            LIMIT 1
        ", [$auction_id, $auction['highest_bid']]);
        if ($highestBidder) {
            $highest_bidder_name = $highestBidder['first_name'] . ' ' . $highestBidder['last_name'];
        }
    }

    // Success response
    echo json_encode([
        'success' => true,
        'current_price' => (float)$auction['current_price'],
        'bid_count' => (int)$auction['bid_count'],
        'time_remaining' => $time_remaining,
        'highest_bidder_name' => $highest_bidder_name,
        'ended' => $ended,
        'new_bids' => false, // Set true if needed for history reload
        'bid_increment' => (float)$auction['bid_increment']
    ]);

} catch (Exception $e) {
    error_log("Auction updates error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load auction data.']);
}
?>
