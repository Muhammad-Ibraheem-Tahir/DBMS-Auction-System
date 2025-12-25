<?php
/**
 * Manage Users - Admin Panel
 * View, edit, ban/unban users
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

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    if ($userId > 0) {
        try {
            $pdo = getDBConnection();

            switch ($action) {
                case 'ban':
                    executeQuery($pdo, "UPDATE users SET is_banned = TRUE WHERE id = ?", [$userId]);
                    $message = 'User has been banned successfully.';
                    logAdminAction($pdo, $_SESSION['user_id'], 'User banned', "Banned user ID: $userId");
                    break;

                case 'unban':
                    executeQuery($pdo, "UPDATE users SET is_banned = FALSE WHERE id = ?", [$userId]);
                    $message = 'User has been unbanned successfully.';
                    logAdminAction($pdo, $_SESSION['user_id'], 'User unbanned', "Unbanned user ID: $userId");
                    break;

                case 'delete':
                    executeQuery($pdo, "DELETE FROM users WHERE id = ?", [$userId]);
                    $message = 'User has been deleted successfully.';
                    logAdminAction($pdo, $_SESSION['user_id'], 'User deleted', "Deleted user ID: $userId");
                    break;
            }
        } catch (Exception $e) {
            $error = 'Failed to perform action.';
            error_log("Manage users error: " . $e->getMessage());
        }
    }
}

// Get users with pagination
$page = (int)($_GET['page'] ?? 1);
$perPage = 10;
$offset = ($page - 1) * $perPage;

try {
    $pdo = getDBConnection();

    // Get total users count
    $totalUsers = fetchCount($pdo, "SELECT COUNT(*) FROM users");

    // Get users
    $users = fetchAll($pdo, "
        SELECT id, email, first_name, last_name, role, is_banned, created_at
        FROM users
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?
    ", [$perPage, $offset]);

    $totalPages = ceil($totalUsers / $perPage);

} catch (Exception $e) {
    $error = 'Failed to load users.';
    error_log("Load users error: " . $e->getMessage());
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>Manage Users</h1>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo sanitize($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo sanitize($error); ?></div>
    <?php endif; ?>

    <div class="dashboard-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)): ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo sanitize($user['first_name'] . ' ' . $user['last_name']); ?></td>
                                <td><?php echo sanitize($user['email']); ?></td>
                                <td>
                                    <span class="role-badge role-<?php echo $user['role']; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $user['is_banned'] ? 'status-banned' : 'status-active'; ?>">
                                        <?php echo $user['is_banned'] ? 'Banned' : 'Active'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <?php if ($user['is_banned']): ?>
                                            <button type="submit" name="action" value="unban" class="btn btn-small btn-success">Unban</button>
                                        <?php else: ?>
                                            <button type="submit" name="action" value="ban" class="btn btn-small btn-warning" onclick="return confirm('Are you sure you want to ban this user?')">Ban</button>
                                        <?php endif; ?>
                                        <button type="submit" name="action" value="delete" class="btn btn-small btn-danger" onclick="return confirm('Are you sure you want to delete this user?')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No users found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="page-link <?php echo $i === $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
