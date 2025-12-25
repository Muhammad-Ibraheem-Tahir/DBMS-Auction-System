<?php
/**
 * Auction Details - Buyer Panel
 * View detailed auction information and place bids
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Check if buyer is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'buyer') {
    redirect('../auth/login.php');
}

$userId = $_SESSION['user_id'];
$auctionId = (int)($_GET['id'] ?? 0);
$auction = null;
$bidHistory = [];
$myLastBid = null;
$error = '';

if ($auctionId > 0) {
    try {
        $pdo = getDBConnection();

        // Get auction details
        $auction = fetchOne($pdo, "
            SELECT a.*, u.first_name, u.last_name, u.email
            FROM auctions a
            JOIN users u ON a.seller_id = u.id
            WHERE a.id = ?
        ", [$auctionId]);

        if (!$auction) {
            $error = 'Auction not found.';
        } else {
            // Get bid history
            $bidHistory = fetchAll($pdo, "
                SELECT b.amount, b.bid_time, u.first_name, u.last_name
                FROM bids b
                JOIN users u ON b.user_id = u.id
                WHERE b.auction_id = ?
                ORDER BY b.bid_time DESC
                LIMIT 10
            ", [$auctionId]);

            // Get user's last bid
            $myLastBid = fetchOne($pdo, "
                SELECT amount, bid_time
                FROM bids
                WHERE auction_id = ? AND user_id = ?
                ORDER BY bid_time DESC
                LIMIT 1
            ", [$auctionId, $userId]);
        }
    } catch (Exception $e) {
        $error = 'Failed to load auction details.';
        error_log("Load auction details error: " . $e->getMessage());
    }
} else {
    $error = 'Invalid auction ID.';
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>Auction Details</h1>
        <a href="view_auctions.php" class="btn btn-secondary">Back to Auctions</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo sanitize($error); ?></div>
    <?php else: ?>

<div class="auction-detail-container" data-auction-id="<?php echo $auction['id']; ?>">
    <!-- Auction Images -->
    <div class="auction-images">
        <?php if ($auction['image']): ?>
            <img src="../uploads/<?php echo sanitize($auction['image']); ?>" alt="<?php echo sanitize($auction['title']); ?>" class="main-image">
        <?php else: ?>
            <div class="no-image-large">No Image Available</div>
        <?php endif; ?>
    </div>

    <!-- Auction Info -->
    <div class="auction-info">
        <h2><?php echo sanitize($auction['title']); ?></h2>
        <p class="auction-description"><?php echo nl2br(sanitize($auction['description'])); ?></p>

        <div class="auction-meta">
            <div class="meta-item">
                <strong>Seller:</strong> <?php echo sanitize($auction['first_name'] . ' ' . $auction['last_name']); ?>
            </div>
            <div class="meta-item">
                <strong>Base Price:</strong> <?php echo formatCurrency($auction['base_price']); ?>
            </div>
            <div class="meta-item">
                <strong>Bid Increment:</strong> <?php echo formatCurrency($auction['bid_increment']); ?>
            </div>
            <div class="meta-item">
                <strong>Current Price:</strong> <span id="current-price" data-min-bid="<?php echo $auction['current_price'] + $auction['bid_increment']; ?>"><?php echo formatCurrency($auction['current_price']); ?></span>
            </div>
            <div class="meta-item">
                <strong>Highest Bidder:</strong> <span id="highest-bidder"><?php echo $highest_bidder_name ?? 'No bids yet'; ?></span>
            </div>
            <div class="meta-item">
                <strong>Status:</strong>
                <span class="status-badge status-<?php echo $auction['status']; ?>">
                    <?php echo ucfirst($auction['status']); ?>
                </span>
            </div>
            <div class="meta-item">
                <strong>Start Time:</strong> <?php echo date('M d, Y H:i', strtotime($auction['start_time'])); ?>
            </div>
            <div class="meta-item">
                <strong>End Time:</strong> <?php echo date('M d, Y H:i', strtotime($auction['end_time'])); ?>
            </div>
            <div class="meta-item">
                <strong>Time Remaining:</strong> <span id="time-left"><?php echo getTimeRemaining($auction['end_time']); ?></span>
            </div>
            <div class="meta-item">
                <strong>Total Bids:</strong> <span id="bid-count"><?php echo count($bidHistory); ?></span>
            </div>
        </div>

        <div id="auction-ended" style="display: none; background: #f8d7da; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: center;">
            <h3>Auction Has Ended</h3>
            <p>The bidding period is over. Check back for the winner.</p>
        </div>

        <?php if ($auction['status'] === 'active' && isAuctionActive($auction['start_time'], $auction['end_time'])): ?>
            <!-- Bid Form -->
            <div class="bid-section">
                <h3>Place Your Bid</h3>
                <?php if ($myLastBid): ?>
                    <p class="my-last-bid">Your last bid: <?php echo formatCurrency($myLastBid['amount']); ?> on <?php echo date('M d, Y H:i', strtotime($myLastBid['bid_time'])); ?></p>
                <?php endif; ?>
                <form id="bid-form" method="POST" action="">
                    <input type="hidden" name="auction_id" value="<?php echo $auction['id']; ?>">
                    <div class="form-group">
                        <label for="bid-amount">Bid Amount ($):</label>
                        <input type="number" id="bid-amount" name="amount" step="0.01" min="<?php echo $auction['current_price'] + $auction['bid_increment']; ?>" value="<?php echo number_format($auction['current_price'] + $auction['bid_increment'], 2); ?>" required>
                        <small>Minimum bid: <?php echo formatCurrency($auction['current_price'] + $auction['bid_increment']); ?></small>
                    </div>
                    <div id="bid-increment" data-increment="<?php echo $auction['bid_increment']; ?>"></div>
                    <button type="submit" class="btn btn-primary">Place Bid</button>
                </form>
            </div>
        <?php endif; ?>

        <!-- Chat with Seller -->
        <div class="chat-section">
            <a href="chat.php?auction_id=<?php echo $auction['id']; ?>" class="btn btn-secondary">Chat with Seller</a>
        </div>
    </div>
</div>

        <!-- Bid History -->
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
                    <tbody id="bid-history">
                        <?php if (!empty($bidHistory)): ?>
                            <?php foreach ($bidHistory as $bid): ?>
                                <tr>
                                    <td><?php echo sanitize($bid['first_name'] . ' ' . $bid['last_name']); ?></td>
                                    <td><?php echo formatCurrency($bid['amount']); ?></td>
                                    <td><?php echo date('M d, Y H:i:s', strtotime($bid['bid_time'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3">No bids yet</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
