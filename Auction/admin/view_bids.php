<?php
/**
 * View Bids - Admin Panel
 * View all bids across auctions
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Check if admin is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
    redirect('../auth/login.php');
}

// Get bids with pagination and filters
$page = (int)($_GET['page'] ?? 1);
$perPage = 15;
$offset = ($page - 1) * $perPage;
$auctionFilter = (int)($_GET['auction'] ?? 0);
$userFilter = (int)($_GET['user'] ?? 0);

try {
    $pdo = getDBConnection();

    // Build query
    $whereClause = '';
    $params = [];

    if ($auctionFilter > 0) {
        $whereClause .= " AND b.auction_id = ?";
        $params[] = $auctionFilter;
    }

    if ($userFilter > 0) {
        $whereClause .= " AND b.user_id = ?";
        $params[] = $userFilter;
    }

    // Get total bids count
    $totalBids = fetchCount($pdo, "
        SELECT COUNT(*)
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        JOIN users u ON b.user_id = u.id
        WHERE 1=1 $whereClause
    ", $params);

    // Get bids
    $bids = fetchAll($pdo, "
        SELECT b.id, b.amount, b.bid_time, a.id as auction_id, a.title as auction_title,
               u.id as user_id, u.first_name, u.last_name, u.email,
               s.first_name as seller_first, s.last_name as seller_last
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        JOIN users u ON b.user_id = u.id
        JOIN users s ON a.seller_id = s.id
        WHERE 1=1 $whereClause
        ORDER BY b.bid_time DESC
        LIMIT ? OFFSET ?
    ", array_merge($params, [$perPage, $offset]));

    $totalPages = ceil($totalBids / $perPage);

    // Get auctions for filter dropdown
    $auctions = fetchAll($pdo, "
        SELECT id, title
        FROM auctions
        ORDER BY title
    ");

    // Get users for filter dropdown
    $users = fetchAll($pdo, "
        SELECT id, first_name, last_name, email
        FROM users
        WHERE role = 'buyer'
        ORDER BY first_name, last_name
    ");

} catch (Exception $e) {
    $error = 'Failed to load bids.';
    error_log("Load bids error: " . $e->getMessage());
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>View Bids</h1>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?php echo sanitize($error); ?></div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="dashboard-card">
        <form method="GET" action="" class="filters-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="auction">Auction:</label>
                    <select id="auction" name="auction">
                        <option value="">All Auctions</option>
                        <?php foreach ($auctions as $auction): ?>
                            <option value="<?php echo $auction['id']; ?>" <?php echo $auctionFilter == $auction['id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($auction['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="user">Bidder:</label>
                    <select id="user" name="user">
                        <option value="">All Bidders</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo $userFilter == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($user['first_name'] . ' ' . $user['last_name']); ?> (<?php echo sanitize($user['email']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="view_bids.php" class="btn btn-secondary">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Bids Table -->
    <div class="dashboard-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Bid ID</th>
                        <th>Amount</th>
                        <th>Auction</th>
                        <th>Bidder</th>
                        <th>Seller</th>
                        <th>Bid Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($bids)): ?>
                        <?php foreach ($bids as $bid): ?>
                            <tr>
                                <td><?php echo $bid['id']; ?></td>
                                <td><?php echo formatCurrency($bid['amount']); ?></td>
                                <td>
                                    <a href="manage_auctions.php?search=<?php echo urlencode($bid['auction_title']); ?>">
                                        <?php echo sanitize($bid['auction_title']); ?>
                                    </a>
                                    <br><small>ID: <?php echo $bid['auction_id']; ?></small>
                                </td>
                                <td>
                                    <?php echo sanitize($bid['first_name'] . ' ' . $bid['last_name']); ?>
                                    <br><small><?php echo sanitize($bid['email']); ?></small>
                                </td>
                                <td><?php echo sanitize($bid['seller_first'] . ' ' . $bid['seller_last']); ?></td>
                                <td><?php echo date('M d, Y H:i:s', strtotime($bid['bid_time'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">No bids found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&auction=<?php echo $auctionFilter; ?>&user=<?php echo $userFilter; ?>" class="page-link <?php echo $i === $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
