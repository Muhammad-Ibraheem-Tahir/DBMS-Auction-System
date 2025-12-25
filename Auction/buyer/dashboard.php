<?php
/**
 * Buyer Dashboard
 * Overview of buyer's bidding activity
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Check if buyer is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'buyer') {
    redirect('../auth/login.php');
}

$userId = $_SESSION['user_id'];
$stats = [];
$error = '';

try {
    $pdo = getDBConnection();

    // Get buyer statistics
    $stats['total_bids'] = fetchCount($pdo, "SELECT COUNT(*) FROM bids WHERE user_id = ?", [$userId]);
    $stats['active_bids'] = fetchCount($pdo, "
        SELECT COUNT(DISTINCT b.auction_id)
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        WHERE b.user_id = ? AND a.status = 'active'
    ", [$userId]);
    $stats['won_auctions'] = fetchCount($pdo, "
        SELECT COUNT(*)
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        WHERE b.user_id = ? AND a.status = 'sold' AND b.amount = a.current_price
    ", [$userId]);
    $stats['lost_auctions'] = fetchCount($pdo, "
        SELECT COUNT(DISTINCT b.auction_id)
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        WHERE b.user_id = ? AND a.status IN ('closed', 'sold') AND b.amount < a.current_price
    ", [$userId]);

    // Get active bids
    $activeBids = fetchAll($pdo, "
        SELECT a.id, a.title, a.current_price, a.end_time, b.amount as my_bid, b.bid_time
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        WHERE b.user_id = ? AND a.status = 'active'
        ORDER BY b.bid_time DESC
        LIMIT 5
    ", [$userId]);

    // Get won auctions
    $wonAuctions = fetchAll($pdo, "
        SELECT a.id, a.title, a.current_price, a.end_time
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        WHERE b.user_id = ? AND a.status = 'sold' AND b.amount = a.current_price
        ORDER BY a.end_time DESC
        LIMIT 5
    ", [$userId]);

} catch (Exception $e) {
    $error = 'Failed to load dashboard data.';
    error_log("Buyer dashboard error: " . $e->getMessage());
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>Buyer Dashboard</h1>
        <p>Welcome back, <?php echo sanitize($_SESSION['user_name']); ?>!</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo sanitize($error); ?></div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['total_bids'] ?? 0); ?></h3>
                <p>Total Bids</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">⚡</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['active_bids'] ?? 0); ?></h3>
                <p>Active Bids</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">🏆</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['won_auctions'] ?? 0); ?></h3>
                <p>Won Auctions</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">❌</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['lost_auctions'] ?? 0); ?></h3>
                <p>Lost Auctions</p>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="dashboard-card">
        <h2>Quick Actions</h2>
        <div class="action-buttons">
            <a href="view_auctions.php" class="btn btn-primary">Browse Auctions</a>
            <a href="my_bids.php" class="btn btn-secondary">My Bids</a>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="dashboard-grid">
        <!-- Active Bids -->
        <div class="dashboard-card">
            <h2>Your Active Bids</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Auction</th>
                            <th>Current Price</th>
                            <th>Your Bid</th>
                            <th>End Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($activeBids)): ?>
                            <?php foreach ($activeBids as $bid): ?>
                                <tr>
                                    <td><?php echo sanitize($bid['title']); ?></td>
                                    <td><?php echo formatCurrency($bid['current_price']); ?></td>
                                    <td><?php echo formatCurrency($bid['my_bid']); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($bid['end_time'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">No active bids</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <a href="my_bids.php" class="btn btn-primary">View All Bids</a>
        </div>

        <!-- Won Auctions -->
        <div class="dashboard-card">
            <h2>Auctions You've Won</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Auction</th>
                            <th>Final Price</th>
                            <th>End Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($wonAuctions)): ?>
                            <?php foreach ($wonAuctions as $auction): ?>
                                <tr>
                                    <td><?php echo sanitize($auction['title']); ?></td>
                                    <td><?php echo formatCurrency($auction['current_price']); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($auction['end_time'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3">No won auctions yet</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
