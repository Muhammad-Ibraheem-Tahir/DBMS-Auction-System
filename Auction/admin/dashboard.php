<?php
/**
 * Admin Dashboard
 * Overview of system statistics and quick actions
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Check if admin is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
    redirect('../auth/login.php');
}

$stats = [];
$error = '';

try {
    $pdo = getDBConnection();

    // Get statistics
    $stats['total_users'] = fetchCount($pdo, "SELECT COUNT(*) FROM users");
    $stats['total_auctions'] = fetchCount($pdo, "SELECT COUNT(*) FROM auctions");
    $stats['active_auctions'] = fetchCount($pdo, "SELECT COUNT(*) FROM auctions WHERE status = 'active'");
    $stats['total_bids'] = fetchCount($pdo, "SELECT COUNT(*) FROM bids");
    $stats['total_revenue'] = fetchOne($pdo, "
        SELECT COALESCE(SUM(b.amount), 0) as revenue
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        WHERE a.status = 'sold'
    ")['revenue'];

    // Recent users
    $recentUsers = fetchAll($pdo, "
        SELECT id, first_name, last_name, email, role, created_at
        FROM users
        ORDER BY created_at DESC
        LIMIT 5
    ");

    // Recent auctions
    $recentAuctions = fetchAll($pdo, "
        SELECT a.id, a.title, u.first_name, u.last_name, a.status, a.created_at
        FROM auctions a
        JOIN users u ON a.seller_id = u.id
        ORDER BY a.created_at DESC
        LIMIT 5
    ");

    // Recent bids
    $recentBids = fetchAll($pdo, "
        SELECT b.id, b.amount, b.bid_time, a.title, u.first_name, u.last_name
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        JOIN users u ON b.user_id = u.id
        ORDER BY b.bid_time DESC
        LIMIT 5
    ");

} catch (Exception $e) {
    $error = 'Failed to load dashboard data.';
    error_log("Dashboard error: " . $e->getMessage());
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>Admin Dashboard</h1>
        <p>Welcome back, <?php echo sanitize($_SESSION['user_name']); ?>!</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo sanitize($error); ?></div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['total_users'] ?? 0); ?></h3>
                <p>Total Users</p>
            </div>
        </div>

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

    <!-- Recent Activity -->
    <div class="dashboard-grid">
        <!-- Recent Users -->
        <div class="dashboard-card">
            <h2>Recent Users</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentUsers)): ?>
                            <?php foreach ($recentUsers as $user): ?>
                                <tr>
                                    <td><?php echo sanitize($user['first_name'] . ' ' . $user['last_name']); ?></td>
                                    <td><?php echo sanitize($user['email']); ?></td>
                                    <td>
                                        <span class="role-badge role-<?php echo $user['role']; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">No users found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <a href="manage_users.php" class="btn btn-primary">View All Users</a>
        </div>

        <!-- Recent Auctions -->
        <div class="dashboard-card">
            <h2>Recent Auctions</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Seller</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentAuctions)): ?>
                            <?php foreach ($recentAuctions as $auction): ?>
                                <tr>
                                    <td><?php echo sanitize($auction['title']); ?></td>
                                    <td><?php echo sanitize($auction['first_name'] . ' ' . $auction['last_name']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $auction['status']; ?>">
                                            <?php echo ucfirst($auction['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($auction['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">No auctions found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <a href="manage_auctions.php" class="btn btn-primary">View All Auctions</a>
        </div>

        <!-- Recent Bids -->
        <div class="dashboard-card">
            <h2>Recent Bids</h2>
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
            <a href="view_bids.php" class="btn btn-primary">View All Bids</a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
