<?php
/**
 * View Auctions - Buyer Panel
 * Browse and search active auctions
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Check if buyer is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'buyer') {
    redirect('../auth/login.php');
}

// Get auctions with pagination and filters
$page = (int)($_GET['page'] ?? 1);
$perPage = 12;
$offset = ($page - 1) * $perPage;
$search = sanitize($_GET['search'] ?? '');
$sortBy = sanitize($_GET['sort'] ?? 'end_time'); // end_time, current_price, title

try {
    $pdo = getDBConnection();

    // Build query
    $whereClause = "WHERE a.status = 'active' AND a.start_time <= NOW() AND a.end_time > NOW()";
    $params = [];
    $orderBy = 'a.end_time ASC'; // Default sort

    if (!empty($search)) {
        $whereClause .= " AND (a.title LIKE ? OR a.description LIKE ?)";
        $searchParam = "%$search%";
        $params = array_fill(0, 2, $searchParam);
    }

    // Sort options
    switch ($sortBy) {
        case 'current_price':
            $orderBy = 'a.current_price ASC';
            break;
        case 'title':
            $orderBy = 'a.title ASC';
            break;
        case 'end_time':
        default:
            $orderBy = 'a.end_time ASC';
            break;
    }

    // Get total auctions count
    $totalAuctions = fetchCount($pdo, "
        SELECT COUNT(*)
        FROM auctions a
        $whereClause
    ", $params);

    // Get auctions
    $auctions = fetchAll($pdo, "
        SELECT a.id, a.title, a.description, a.base_price, a.current_price, a.end_time,
               a.image, u.first_name, u.last_name,
               COALESCE(b.bid_count, 0) as bid_count
        FROM auctions a
        JOIN users u ON a.seller_id = u.id
        LEFT JOIN (
            SELECT auction_id, COUNT(*) as bid_count
            FROM bids
            GROUP BY auction_id
        ) b ON a.id = b.auction_id
        $whereClause
        ORDER BY $orderBy
        LIMIT ? OFFSET ?
    ", array_merge($params, [$perPage, $offset]));

    $totalPages = ceil($totalAuctions / $perPage);

} catch (Exception $e) {
    $error = 'Failed to load auctions.';
    error_log("Load auctions error: " . $e->getMessage());
}

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>Browse Auctions</h1>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?php echo sanitize($error); ?></div>
    <?php endif; ?>

    <!-- Search and Filters -->
    <div class="dashboard-card">
        <form method="GET" action="" class="filters-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="search">Search:</label>
                    <input type="text" id="search" name="search" value="<?php echo sanitize($search); ?>" placeholder="Title or description">
                </div>
                <div class="form-group">
                    <label for="sort">Sort by:</label>
                    <select id="sort" name="sort">
                        <option value="end_time" <?php echo $sortBy === 'end_time' ? 'selected' : ''; ?>>Ending Soon</option>
                        <option value="current_price" <?php echo $sortBy === 'current_price' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="title" <?php echo $sortBy === 'title' ? 'selected' : ''; ?>>Title A-Z</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <a href="view_auctions.php" class="btn btn-secondary">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Auctions Grid -->
    <div class="auctions-grid">
        <?php if (!empty($auctions)): ?>
            <?php foreach ($auctions as $auction): ?>
                <div class="auction-card">
                    <div class="auction-image">
                        <?php if ($auction['image']): ?>
                            <img src="../uploads/<?php echo sanitize($auction['image']); ?>" alt="<?php echo sanitize($auction['title']); ?>">
                        <?php else: ?>
                            <div class="no-image">No Image</div>
                        <?php endif; ?>
                    </div>
                    <div class="auction-info">
                        <h3><?php echo sanitize($auction['title']); ?></h3>
                        <p class="auction-seller">Seller: <?php echo sanitize($auction['first_name'] . ' ' . $auction['last_name']); ?></p>
                        <p class="auction-description"><?php echo sanitize(substr($auction['description'], 0, 100)) . (strlen($auction['description']) > 100 ? '...' : ''); ?></p>
                        <div class="auction-details">
                            <div class="detail-item">
                                <strong>Current Price:</strong> <?php echo formatCurrency($auction['current_price']); ?>
                            </div>
                            <div class="detail-item">
                                <strong>Bids:</strong> <?php echo $auction['bid_count']; ?>
                            </div>
                            <div class="detail-item">
                                <strong>Ends:</strong> <?php echo date('M d, H:i', strtotime($auction['end_time'])); ?>
                            </div>
                            <div class="detail-item">
                                <strong>Time Left:</strong> <?php echo getTimeRemaining($auction['end_time']); ?>
                            </div>
                        </div>
                        <div class="auction-actions">
                            <a href="auction_details.php?id=<?php echo $auction['id']; ?>" class="btn btn-primary">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-auctions">
                <p>No active auctions found.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php
            $queryParams = [];
            if (!empty($search)) $queryParams['search'] = $search;
            if (!empty($sortBy)) $queryParams['sort'] = $sortBy;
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

<?php include '../includes/footer.php'; ?>
