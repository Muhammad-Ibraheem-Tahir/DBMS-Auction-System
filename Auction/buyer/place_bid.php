<?php
/**
 * Place Bid API Endpoint - Secure AJAX Handler
 * Handles real-time bid placement with concurrent safety using DB transactions
 * Validates bid amount, auction status, and prevents invalid/duplicate bids
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Security: Check if buyer is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'buyer') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

header('Content-Type: application/json');

// Get POST data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$auction_id = (int)($_POST['auction_id'] ?? 0);
$amount = (float)($_POST['amount'] ?? 0);

if ($auction_id <= 0 || $amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid auction ID or bid amount.']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();

    // Lock the auction row for concurrent safety
    $auction = fetchOne($pdo, "
        SELECT id, current_price, bid_increment, status, end_time
        FROM auctions
        WHERE id = ? FOR UPDATE
    ", [$auction_id]);

    if (!$auction) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Auction not found.']);
        exit;
    }

    // Check if auction is active and not ended
    $now = date('Y-m-d H:i:s');
    if ($auction['status'] !== 'active' || $auction['end_time'] <= $now) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Auction is not active or has ended.']);
        exit;
    }

    $current_price = (float)$auction['current_price'];
    $bid_increment = (float)$auction['bid_increment'] ?: 5.00;

    // Validate bid amount
    if ($amount <= $current_price) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Bid must be higher than current price.']);
        exit;
    }

    if (($amount - $current_price) < $bid_increment) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => "Bid must be at least current price + $" . $bid_increment . ". Minimum: $" . ($current_price + $bid_increment) . "."]);
        exit;
    }

    // Insert the bid (unique constraint will prevent duplicates)
    $stmt = $pdo->prepare("
        INSERT INTO bids (user_id, auction_id, amount, bid_time)
        VALUES (?, ?, ?, NOW())
    ");
    $result = $stmt->execute([$user_id, $auction_id, $amount]);

    if (!$result) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Failed to place bid. Please try again.']);
        exit;
    }

    // Update current price if this bid is higher
    if ($amount > $current_price) {
        executeQuery($pdo, "
            UPDATE auctions
            SET current_price = ?, updated_at = NOW()
            WHERE id = ?
        ", [$amount, $auction_id]);
    }

    $pdo->commit();

    // Success response
    echo json_encode([
        'success' => true,
        'message' => 'Bid placed successfully!',
        'new_price' => $amount,
        'new_bids' => true // Trigger history reload
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Bid placement error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again.']);
}
?>
