<?php
/**
 * Manage Auctions - Admin Panel
 * View, edit, and delete auctions
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Check if admin is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
    redirect('../auth/login.php');
}

$message = '';
$error = '';

// Handle auction actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $auctionId = (int)($_POST['auction_id'] ?? 0);

    if ($auctionId > 0) {
        try {
            $pdo = getDBConnection();

            switch ($action) {
                case 'delete':
                    executeQuery($pdo, "DELETE FROM auctions WHERE id = ?", [$auctionId]);
                    $message = 'Auction has been deleted successfully.';
                    logAdminAction($pdo, $_SESSION['user_id'], 'Auction deleted', "Deleted auction ID: $auctionId");
                    break;

                case 'close':
                    executeQuery($pdo, "UPDATE auctions SET status = 'closed' WHERE id = ?", [$auctionId]);
                    $message = 'Auction has been closed successfully.';
                    logAdminAction($pdo, $_SESSION['user_id'], 'Auction closed', "Closed auction ID: $auctionId");
                    break;

                case 'activate':
                    executeQuery($pdo, "UPDATE auctions SET status = 'active' WHERE id = ?", [$auctionId]);
                    $message = 'Auction has been activated successfully.';
                    logAdminAction($pdo, $_SESSION['user_id'], 'Auction activated', "Activated auction ID: $auctionId");
                    break;
            }
        } catch (Exception $e) {
            $error = 'Failed to perform action.';
            error_log("Manage auctions error: " . $e->getMessage());
        }
    }
}

// Get auctions with pagination and search
$page = (int)($_GET['page'] ?? 1);
$perPage = 10;
$offset = ($page - 1) * $perPage;
$search = sanitize($_GET['search'] ?? '');
$statusFilter = sanitize($_GET['status'] ?? '');

try {
    $pdo = getDBConnection();

    // Build query
    $whereClause = '';
    $params = [];

    if (!empty($search)) {
        $whereClause .= " AND (a.title LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
        $searchParam = "%$search%";
        $params = array_fill(0, 4, $searchParam);
    }

    if (!empty($statusFilter)) {
        $whereClause .= " AND a.status = ?";
        $params[] = $statusFilter;
    }

    // Get total auctions count
    $totalAuctions = fetchCount($pdo, "
        SELECT COUNT(*)
        FROM auctions a
        JOIN users u ON a.seller_id = u.id
        WHERE 1=1 $whereClause
    ", $params);

    // Get auctions
    $auctions = fetchAll($pdo, "
        SELECT a.id, a.title, a.base_price, a.current_price, a.status, a.start_time, a.end_time,
               a.created_at, u.first_name, u.last_name, u.email,
               COALESCE(b.bid_count, 0) as bid_count
        FROM auctions a
        JOIN users u ON a.seller_id = u.id
        LEFT JOIN (
            SELECT auction_id, COUNT(*) as bid_count
            FROM bids
            GROUP BY auction_id
        ) b ON a.id = b.auction_id
        WHERE 1=1 $whereClause
        ORDER BY a.created_at DESC
        LIMIT ? OFFSET ?
    ", array_merge($params, [$perPage, $offset]));

    $totalPages = ceil($totalAuctions / $perPage);

} catch (Exception $e) {
    $error = 'Failed to load auctions.';
    error_log("Load auctions error: " . $e->getMessage());
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>Manage Auctions</h1>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo sanitize($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo sanitize($error); ?></div>
    <?php endif; ?>

    <!-- Filters and Search -->
    <div class="dashboard-card">
        <form method="GET" action="" class="filters-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="search">Search:</label>
                    <input type="text" id="search" name="search" value="<?php echo sanitize($search); ?>" placeholder="Title, seller name, or email">
                </div>
                <div class="form-group">
                    <label for="status">Status:</label>
                    <select id="status" name="status">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="closed" <?php echo $statusFilter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                        <option value="sold" <?php echo $statusFilter === 'sold' ? 'selected' : ''; ?>>Sold</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Search</button>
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
                        <th>ID</th>
                        <th>Title</th>
                        <th>Seller</th>
                        <th>Base Price</th>
                        <th>Current Price</th>
                        <th>Bids</th>
                        <th>Status</th>
                        <th>End Time</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($auctions)): ?>
                        <?php foreach ($auctions as $auction): ?>
                            <tr>
                                <td><?php echo $auction['id']; ?></td>
                                <td><?php echo sanitize($auction['title']); ?></td>
                                <td>
                                    <?php echo sanitize($auction['first_name'] . ' ' . $auction['last_name']); ?>
                                    <br><small><?php echo sanitize($auction['email']); ?></small>
                                </td>
                                <td><?php echo formatCurrency($auction['base_price']); ?></td>
                                <td><?php echo formatCurrency($auction['current_price']); ?></td>
                                <td><?php echo $auction['bid_count']; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $auction['status']; ?>">
                                        <?php echo ucfirst($auction['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y H:i', strtotime($auction['end_time'])); ?></td>
                                <td>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="auction_id" value="<?php echo $auction['id']; ?>">
                                        <?php if ($auction['status'] === 'active'): ?>
                                            <button type="submit" name="action" value="close" class="btn btn-small btn-warning" onclick="return confirm('Are you sure you want to close this auction?')">Close</button>
                                        <?php else: ?>
                                            <button type="submit" name="action" value="activate" class="btn btn-small btn-success" onclick="return confirm('Are you sure you want to activate this auction?')">Activate</button>
                                        <?php endif; ?>
                                        <button type="submit" name="action" value="delete" class="btn btn-small btn-danger" onclick="return confirm('Are you sure you want to delete this auction?')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9">No auctions found</td>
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
                if (!empty($search)) $queryParams['search'] = $search;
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
