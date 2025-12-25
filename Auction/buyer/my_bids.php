<?php
/**
 * My Bids - Buyer Panel
 * View all bids placed by the buyer
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Check if buyer is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'buyer') {
    redirect('../auth/login.php');
}

$userId = $_SESSION['user_id'];

// Get bids with pagination
$page = (int)($_GET['page'] ?? 1);
$perPage = 10;
$offset = ($page - 1) * $perPage;
$statusFilter = sanitize($_GET['status'] ?? '');

try {
    $pdo = getDBConnection();

    // Build query
    $whereClause = "WHERE b.user_id = ?";
    $params = [$userId];

    if (!empty($statusFilter)) {
        if ($statusFilter === 'active') {
            $whereClause .= " AND a.status = 'active'";
        } elseif ($statusFilter === 'won') {
            $whereClause .= " AND a.status = 'sold' AND b.amount = a.current_price";
        } elseif ($statusFilter === 'lost') {
            $whereClause .= " AND a.status IN ('closed', 'sold') AND b.amount < a.current_price";
        }
    }

    // Get total bids count
    $totalBids = fetchCount($pdo, "
        SELECT COUNT(*)
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        $whereClause
    ", $params);

    // Get bids
    $bids = fetchAll($pdo, "
        SELECT b.id, b.amount, b.bid_time, a.id as auction_id, a.title, a.current_price,
               a.status, a.end_time, u.first_name, u.last_name
        FROM bids b
        JOIN auctions a ON b.auction_id = a.id
        JOIN users u ON a.seller_id = u.id
        $whereClause
        ORDER BY b.bid_time DESC
        LIMIT ? OFFSET ?
    ", array_merge($params, [$perPage, $offset]));

    $totalPages = ceil($totalBids / $perPage);

} catch (Exception $e) {
    $error = 'Failed to load bids.';
    error_log("Load my bids error: " . $e->getMessage());
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>My Bids</h1>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        <a href="view_auctions.php" class="btn btn-primary">Browse Auctions</a>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?php echo sanitize($error); ?></div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="dashboard-card">
        <form method="GET" action="" class="filters-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="status">Filter by Status:</label>
                    <select id="status" name="status">
                        <option value="">All Bids</option>
                        <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active Auctions</option>
                        <option value="won" <?php echo $statusFilter === 'won' ? 'selected' : ''; ?>>Won Auctions</option>
                        <option value="lost" <?php echo $statusFilter === 'lost' ? 'selected' : ''; ?>>Lost Auctions</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="my_bids.php" class="btn btn-secondary">Clear</a>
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
                        <th>Auction</th>
                        <th>Seller</th>
                        <th>Your Bid</th>
                        <th>Current Price</th>
                        <th>Status</th>
                        <th>Bid Time</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($bids)): ?>
                        <?php foreach ($bids as $bid): ?>
                            <tr>
                                <td><?php echo sanitize($bid['title']); ?></td>
                                <td><?php echo sanitize($bid['first_name'] . ' ' . $bid['last_name']); ?></td>
                                <td><?php echo formatCurrency($bid['amount']); ?></td>
                                <td><?php echo formatCurrency($bid['current_price']); ?></td>
                                <td>
                                    <?php
                                    $bidStatus = 'Lost';
                                    if ($bid['status'] === 'active') {
                                        $bidStatus = 'Active';
                                    } elseif ($bid['status'] === 'sold' && $bid['amount'] == $bid['current_price']) {
                                        $bidStatus = 'Won';
                                    }
                                    ?>
                                    <span class="status-badge status-<?php echo strtolower($bidStatus); ?>">
                                        <?php echo $bidStatus; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y H:i', strtotime($bid['bid_time'])); ?></td>
                                <td>
                                    <a href="auction_details.php?id=<?php echo $bid['auction_id']; ?>" class="btn btn-small btn-primary">View Auction</a>
                                    <?php if ($bid['status'] === 'active'): ?>
                                        <a href="view_auctions.php" class="btn btn-small btn-secondary">Bid Again</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No bids found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php
                $queryParams = [];
                if (!empty($statusFilter)) $queryParams['status'] = $statusFilter;
                $queryString = http_build_query($queryParams);
                ?>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?php echo $i; ?><?php echo $queryString ? '&' . $queryString : ''; ?>" class="page-link <?php echo $i === $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
