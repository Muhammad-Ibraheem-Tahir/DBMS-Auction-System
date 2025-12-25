<?php
/**
 * Sidebar Navigation for Admin Panel
 * Role-based navigation menu
 */

$currentPage = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar">
    <nav class="sidebar-nav">
        <ul>
            <li>
                <a href="dashboard.php" class="<?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📊</span>
                    Dashboard
                </a>
            </li>
            <li>
                <a href="manage_users.php" class="<?php echo $currentPage === 'manage_users.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">👥</span>
                    Manage Users
                </a>
            </li>
            <li>
                <a href="manage_auctions.php" class="<?php echo $currentPage === 'manage_auctions.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">🏷️</span>
                    Manage Auctions
                </a>
            </li>
            <li>
                <a href="view_bids.php" class="<?php echo $currentPage === 'view_bids.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">💰</span>
                    View Bids
                </a>
            </li>
            <li>
                <a href="system_logs.php" class="<?php echo $currentPage === 'system_logs.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📋</span>
                    System Logs
                </a>
            </li>
        </ul>
    </nav>
</aside>
