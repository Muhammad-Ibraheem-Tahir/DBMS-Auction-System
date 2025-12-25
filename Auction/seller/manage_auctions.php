<?php
/**
 * Manage Auctions - Seller Panel
 * View and manage seller's own auctions
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Check if seller is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'seller') {
    redirect('../auth/login.php');
}

$userId = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle auction actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $auctionId = (int)($_POST['auction_id'] ?? 0);

    if ($auctionId > 0) {
        try {
            $pdo = getDBConnection();

            // Verify auction belongs to seller
            $auction = fetchOne($pdo, "SELECT id, status FROM auctions WHERE id = ? AND seller_id = ?", [$auctionId, $userId]);
            if (!$auction) {
                $error = 'Auction not found or access denied.';
            } else {
                switch ($action) {
                    case 'delete':
                        if ($auction['status'] === 'active') {
                            $error = 'Cannot delete active auction.';
                        } else {
                            executeQuery($pdo, "DELETE FROM auctions WHERE id = ?", [$auctionId]);
                            $message = 'Auction has been deleted successfully.';
                        }
                        break;

                    case 'close':
                        if ($auction['status'] === 'active') {
                            executeQuery($pdo, "UPDATE auctions SET status = 'closed' WHERE id = ?", [$auctionId]);
                            $message = 'Auction has been closed successfully.';
                        } else {
                            $error = 'Auction is not active.';
                        }
                        break;

                    case 'mark_sold':
                        if ($auction['status'] === 'closed') {
                            executeQuery($pdo, "UPDATE auctions SET status = 'sold' WHERE id = ?", [$auctionId]);
                            $message = 'Auction has been marked as sold successfully.';
                        } else {
                            $error = 'Auction must be closed before marking as sold.';
                        }
                        break;
                }
            }
        } catch (Exception $e) {
            $error = 'Failed to perform action.';
            error_log("Manage seller auctions error: " . $e->getMessage());
        }
    }
}

// Get seller's auctions with pagination
$page = (int)($_GET['page'] ?? 1);
$perPage = 10;
$offset = ($page - 1) * $perPage;
$statusFilter = sanitize($_GET['status'] ?? '');

try {
    $pdo = getDBConnection();

    // Build query
    $whereClause = "WHERE a.seller_id = ?";
    $params = [$userId];

    if (!empty($statusFilter)) {
        $whereClause .= " AND a.status = ?";
        $params[] = $statusFilter;
    }

    // Get total auctions count
    $totalAuctions = fetchCount($pdo, "
        SELECT COUNT(*)
        FROM auctions a
        $whereClause
    ", $params);

    // Get auctions
    $auctions = fetchAll($pdo, "
        SELECT a.id, a.title, a.base_price, a.current_price, a.status, a.start_time, a.end_time,
               a.created_at, COALESCE(b.bid_count, 0) as bid_count
        FROM auctions a
        LEFT JOIN (
            SELECT auction_id, COUNT(*) as bid_count
            FROM bids
            GROUP BY auction_id
        ) b ON a.id = b.auction_id
        $whereClause
        ORDER BY a.created_at DESC
        LIMIT ? OFFSET ?
    ", array_merge($params, [$perPage, $offset]));

    $totalPages = ceil($totalAuctions / $perPage);

} catch (Exception $e) {
    $error = 'Failed to load auctions.';
    error_log("Load seller auctions error: " . $e->getMessage());
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>Manage Your Auctions</h1>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        <a href="create_auction.php" class="btn btn-primary">Create New Auction</a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo sanitize($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo sanitize($error); ?></div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="dashboard-card">
        <form method="GET" action="" class="filters-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="status">Status:</label>
                    <select id="status" name="status">
                        <option value="">All Auctions</option>
                        <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="closed" <?php echo $statusFilter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                        <option value="sold" <?php echo $statusFilter === 'sold' ? 'selected' : ''; ?>>Sold</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="manage_auctions.php" class="btn btn-secondary">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Auctions Table -->
    <div class="dashboard-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Base Price</th>
                        <th>Current Price</th>
                        <th>Bids</th>
                        <th>Status</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($auctions)): ?>
                        <?php foreach ($auctions as $auction): ?>
                            <tr>
                                <td><?php echo sanitize($auction['title']); ?></td>
                                <td><?php echo formatCurrency($auction['base_price']); ?></td>
                                <td><?php echo formatCurrency($auction['current_price']); ?></td>
                                <td><?php echo $auction['bid_count']; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $auction['status']; ?>">
                                        <?php echo ucfirst($auction['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y H:i', strtotime($auction['start_time'])); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($auction['end_time'])); ?></td>
                                <td>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="auction_id" value="<?php echo $auction['id']; ?>">
                                        <?php if ($auction['status'] === 'active'): ?>
                                            <button type="submit" name="action" value="close" class="btn btn-small btn-warning" onclick="return confirm('Are you sure you want to close this auction?')">Close</button>
                                        <?php elseif ($auction['status'] === 'closed'): ?>
                                            <button type="submit" name="action" value="mark_sold" class="btn btn-small btn-success" onclick="return confirm('Are you sure you want to mark this auction as sold?')">Mark Sold</button>
                                        <?php endif; ?>
                                        <?php if ($auction['status'] !== 'active'): ?>
                                            <button type="submit" name="action" value="delete" class="btn btn-small btn-danger" onclick="return confirm('Are you sure you want to delete this auction?')">Delete</button>
                                        <?php endif; ?>
                                    </form>
                                    <a href="view_bids.php?auction_id=<?php echo $auction['id']; ?>" class="btn btn-small btn-info">View Bids</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">No auctions found</td>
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
