<?php
/**
 * Seller Dashboard
 * Overview of seller's auctions and statistics
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Check if seller is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'seller') {
    redirect('../auth/login.php');
}

$userId = $_SESSION['user_id'];
$stats = [];
$error = '';

try {
    $pdo = getDBConnection();

    // Get seller statistics
    $stats['total_auctions'] = fetchCount($pdo, "SELECT COUNT(*) FROM auctions WHERE seller_id = ?", [$userId]);
    $stats['active_auctions'] = fetchCount($pdo, "SELECT COUNT(*) FROM auctions WHERE seller_id = ? AND status = 'active'", [$userId]);
    $stats['closed_auctions'] = fetchCount($pdo, "SELECT COUNT(*) FROM auctions WHERE seller_id = ? AND status = 'closed'", [$userId]);
    $stats['sold_auctions'] = fetchCount($pdo, "SELECT COUNT(*) FROM auctions WHERE seller_id = ? AND status = 'sold'", [$userId]);
    $stats['total_bids'] = fetchCount($pdo, "
        SELECT COUNT(*)
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        WHERE a.seller_id = ?
    ", [$userId]);
    $stats['total_revenue'] = fetchOne($pdo, "
        SELECT COALESCE(SUM(b.amount), 0) as revenue
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        WHERE a.seller_id = ? AND a.status = 'sold'
    ", [$userId])['revenue'];

    // Get recent auctions
    $recentAuctions = fetchAll($pdo, "
        SELECT a.id, a.title, a.status, a.current_price, a.end_time,
               COALESCE(b.bid_count, 0) as bid_count
        FROM auctions a
        LEFT JOIN (
            SELECT auction_id, COUNT(*) as bid_count
            FROM bids
            GROUP BY auction_id
        ) b ON a.id = b.auction_id
        WHERE a.seller_id = ?
        ORDER BY a.created_at DESC
        LIMIT 5
    ", [$userId]);

    // Get recent bids on seller's auctions
    $recentBids = fetchAll($pdo, "
        SELECT b.amount, b.bid_time, a.title,
               u.first_name, u.last_name
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        JOIN users u ON b.user_id = u.id
        WHERE a.seller_id = ?
        ORDER BY b.bid_time DESC
        LIMIT 5
    ", [$userId]);

} catch (Exception $e) {
    $error = 'Failed to load dashboard data.';
    error_log("Seller dashboard error: " . $e->getMessage());
}

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>Seller Dashboard</h1>
        <p>Welcome back, <?php echo sanitize($_SESSION['user_name']); ?>!</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo sanitize($error); ?></div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">🏷️</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['total_auctions'] ?? 0); ?></h3>
                <p>Total Auctions</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">⚡</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['active_auctions'] ?? 0); ?></h3>
                <p>Active Auctions</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">✅</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['sold_auctions'] ?? 0); ?></h3>
                <p>Sold Auctions</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['total_bids'] ?? 0); ?></h3>
                <p>Total Bids</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">💵</div>
            <div class="stat-content">
                <h3><?php echo formatCurrency($stats['total_revenue'] ?? 0); ?></h3>
                <p>Total Revenue</p>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="dashboard-card">
        <h2>Quick Actions</h2>
        <div class="action-buttons">
            <a href="create_auction.php" class="btn btn-primary">Create New Auction</a>
            <a href="manage_auctions.php" class="btn btn-secondary">Manage Auctions</a>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="dashboard-grid">
        <!-- Recent Auctions -->
        <div class="dashboard-card">
            <h2>Your Recent Auctions</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Current Price</th>
                            <th>Bids</th>
                            <th>Status</th>
                            <th>End Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentAuctions)): ?>
                            <?php foreach ($recentAuctions as $auction): ?>
                                <tr>
                                    <td><?php echo sanitize($auction['title']); ?></td>
                                    <td><?php echo formatCurrency($auction['current_price']); ?></td>
                                    <td><?php echo $auction['bid_count']; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $auction['status']; ?>">
                                            <?php echo ucfirst($auction['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y H:i', strtotime($auction['end_time'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5">No auctions found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <a href="manage_auctions.php" class="btn btn-primary">View All Auctions</a>
        </div>

        <!-- Recent Bids -->
        <div class="dashboard-card">
            <h2>Recent Bids on Your Auctions</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Amount</th>
                            <th>Auction</th>
                            <th>Bidder</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentBids)): ?>
                            <?php foreach ($recentBids as $bid): ?>
                                <tr>
                                    <td><?php echo formatCurrency($bid['amount']); ?></td>
                                    <td><?php echo sanitize($bid['title']); ?></td>
                                    <td><?php echo sanitize($bid['first_name'] . ' ' . $bid['last_name']); ?></td>
                                    <td><?php echo date('M d, H:i', strtotime($bid['bid_time'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">No bids found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
