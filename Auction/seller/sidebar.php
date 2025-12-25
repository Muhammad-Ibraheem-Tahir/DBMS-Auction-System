<?php
/**
 * Sidebar Navigation for Seller Panel
 * Role-based navigation menu for sellers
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
                <a href="create_auction.php" class="<?php echo $currentPage === 'create_auction.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">➕</span>
                    Create Auction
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
        </ul>
    </nav>
</aside>
