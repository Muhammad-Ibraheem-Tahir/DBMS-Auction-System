<?php
/**
 * View Bids - Seller Panel
 * View bids on seller's auctions
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Check if seller is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'seller') {
    redirect('../auth/login.php');
}

$userId = $_SESSION['user_id'];
$auctionId = (int)($_GET['auction_id'] ?? 0);
$error = '';

// Get auction details
$auction = null;
if ($auctionId > 0) {
    try {
        $pdo = getDBConnection();
        $auction = fetchOne($pdo, "
            SELECT a.id, a.title, a.base_price, a.current_price, a.status, a.start_time, a.end_time
            FROM auctions a
            WHERE a.id = ? AND a.seller_id = ?
        ", [$auctionId, $userId]);

        if (!$auction) {
            $error = 'Auction not found or access denied.';
        }
    } catch (Exception $e) {
        $error = 'Failed to load auction.';
        error_log("Load auction error: " . $e->getMessage());
    }
} else {
    $error = 'Invalid auction ID.';
}

// Get bids if auction exists
$bids = [];
if ($auction) {
    try {
        $bids = fetchAll($pdo, "
            SELECT b.id, b.amount, b.bid_time, u.first_name, u.last_name, u.email
            FROM bids b
            JOIN users u ON b.user_id = u.id
            WHERE b.auction_id = ?
            ORDER BY b.bid_time DESC
        ", [$auctionId]);
    } catch (Exception $e) {
        $error = 'Failed to load bids.';
        error_log("Load bids error: " . $e->getMessage());
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>View Bids</h1>
        <a href="manage_auctions.php" class="btn btn-secondary">Back to Auctions</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo sanitize($error); ?></div>
    <?php else: ?>

        <!-- Auction Info -->
        <div class="dashboard-card">
            <h2><?php echo sanitize($auction['title']); ?></h2>
            <div class="auction-info">
                <div class="info-item">
                    <strong>Base Price:</strong> <?php echo formatCurrency($auction['base_price']); ?>
                </div>
                <div class="info-item">
                    <strong>Current Price:</strong> <?php echo formatCurrency($auction['current_price']); ?>
                </div>
                <div class="info-item">
                    <strong>Status:</strong>
                    <span class="status-badge status-<?php echo $auction['status']; ?>">
                        <?php echo ucfirst($auction['status']); ?>
                    </span>
                </div>
                <div class="info-item">
                    <strong>Start Time:</strong> <?php echo date('M d, Y H:i', strtotime($auction['start_time'])); ?>
                </div>
                <div class="info-item">
                    <strong>End Time:</strong> <?php echo date('M d, Y H:i', strtotime($auction['end_time'])); ?>
                </div>
                <div class="info-item">
                    <strong>Total Bids:</strong> <?php echo count($bids); ?>
                </div>
            </div>
        </div>

        <!-- Bids Table -->
        <div class="dashboard-card">
            <h2>Bid History</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Bidder</th>
                            <th>Amount</th>
                            <th>Bid Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($bids)): ?>
                            <?php foreach ($bids as $bid): ?>
                                <tr>
                                    <td>
                                        <?php echo sanitize($bid['first_name'] . ' ' . $bid['last_name']); ?>
                                        <br><small><?php echo sanitize($bid['email']); ?></small>
                                    </td>
                                    <td><?php echo formatCurrency($bid['amount']); ?></td>
                                    <td><?php echo date('M d, Y H:i:s', strtotime($bid['bid_time'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3">No bids found for this auction</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Chat Section -->
        <div class="dashboard-card">
            <h2>Chat with Bidders</h2>
            <p>Click on a bidder to start a conversation:</p>
            <div class="bidder-list">
                <?php
                $uniqueBidders = [];
                foreach ($bids as $bid) {
                    $bidderId = $bid['id']; // This is bid id, need user id
                    // Get unique bidders
                    $bidderKey = $bid['first_name'] . $bid['last_name'] . $bid['email'];
                    if (!isset($uniqueBidders[$bidderKey])) {
                        $uniqueBidders[$bidderKey] = $bid;
                    }
                }
                ?>
                <?php if (!empty($uniqueBidders)): ?>
                    <?php foreach ($uniqueBidders as $bidder): ?>
                        <div class="bidder-item">
                            <span><?php echo sanitize($bidder['first_name'] . ' ' . $bidder['last_name']); ?></span>
                            <a href="chat.php?auction_id=<?php echo $auctionId; ?>&user_id=<?php echo $bidder['id']; ?>" class="btn btn-small btn-primary">Chat</a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No bidders to chat with yet.</p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
