<?php
/**
 * Sidebar Navigation for Buyer Panel
 * Role-based navigation menu for buyers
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
                <a href="view_auctions.php" class="<?php echo $currentPage === 'view_auctions.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">🏷️</span>
                    Browse Auctions
                </a>
            </li>
            <li>
                <a href="my_bids.php" class="<?php echo $currentPage === 'my_bids.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">💰</span>
                    My Bids
                </a>
            </li>
            <li>
                <a href="chat.php" class="<?php echo $currentPage === 'chat.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">💬</span>
                    Messages
                </a>
            </li>
        </ul>
    </nav>
</aside>
