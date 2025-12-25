<?php
/**
 * System Logs - Admin Panel
 * View admin actions and system logs
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Check if admin is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
    redirect('../auth/login.php');
}

// Get logs with pagination and filters
$page = (int)($_GET['page'] ?? 1);
$perPage = 20;
$offset = ($page - 1) * $perPage;
$adminFilter = (int)($_GET['admin'] ?? 0);
$actionFilter = sanitize($_GET['action'] ?? '');

try {
    $pdo = getDBConnection();

    // Build query
    $whereClause = '';
    $params = [];

    if ($adminFilter > 0) {
        $whereClause .= " AND l.admin_id = ?";
        $params[] = $adminFilter;
    }

    if (!empty($actionFilter)) {
        $whereClause .= " AND l.action LIKE ?";
        $params[] = "%$actionFilter%";
    }

    // Get total logs count
    $totalLogs = fetchCount($pdo, "
        SELECT COUNT(*)
        FROM admin_logs l
        JOIN users u ON l.admin_id = u.id
        WHERE 1=1 $whereClause
    ", $params);

    // Get logs
    $logs = fetchAll($pdo, "
        SELECT l.id, l.action, l.details, l.ip_address, l.created_at,
               u.first_name, u.last_name, u.email
        FROM admin_logs l
        JOIN users u ON l.admin_id = u.id
        WHERE 1=1 $whereClause
        ORDER BY l.created_at DESC
        LIMIT ? OFFSET ?
    ", array_merge($params, [$perPage, $offset]));

    $totalPages = ceil($totalLogs / $perPage);

    // Get admins for filter dropdown
    $admins = fetchAll($pdo, "
        SELECT id, first_name, last_name, email
        FROM users
        WHERE role = 'admin'
        ORDER BY first_name, last_name
    ");

    // Get unique actions for filter dropdown
    $actions = fetchAll($pdo, "
        SELECT DISTINCT action
        FROM admin_logs
        ORDER BY action
    ");

} catch (Exception $e) {
    $error = 'Failed to load system logs.';
    error_log("Load logs error: " . $e->getMessage());
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>System Logs</h1>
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
                    <label for="admin">Admin:</label>
                    <select id="admin" name="admin">
                        <option value="">All Admins</option>
                        <?php foreach ($admins as $admin): ?>
                            <option value="<?php echo $admin['id']; ?>" <?php echo $adminFilter == $admin['id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($admin['first_name'] . ' ' . $admin['last_name']); ?> (<?php echo sanitize($admin['email']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="action">Action:</label>
                    <select id="action" name="action">
                        <option value="">All Actions</option>
                        <?php foreach ($actions as $act): ?>
                            <option value="<?php echo sanitize($act['action']); ?>" <?php echo $actionFilter === $act['action'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($act['action']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="system_logs.php" class="btn btn-secondary">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Logs Table -->
    <div class="dashboard-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Admin</th>
                        <th>Action</th>
                        <th>Details</th>
                        <th>IP Address</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($logs)): ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo $log['id']; ?></td>
                                <td>
                                    <?php echo sanitize($log['first_name'] . ' ' . $log['last_name']); ?>
                                    <br><small><?php echo sanitize($log['email']); ?></small>
                                </td>
                                <td><?php echo sanitize($log['action']); ?></td>
                                <td><?php echo sanitize($log['details'] ?? 'N/A'); ?></td>
                                <td><?php echo sanitize($log['ip_address'] ?? 'N/A'); ?></td>
                                <td><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">No logs found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&admin=<?php echo $adminFilter; ?>&action=<?php echo urlencode($actionFilter); ?>" class="page-link <?php echo $i === $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
