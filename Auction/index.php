<?php
/**
 * Main Entry Point for Real-Time Auction System
 * Handles routing and includes necessary files
 */

session_start();
require_once 'config/config.php';
require_once 'config/db.php';

// Check if user is logged in and redirect to appropriate dashboard
if (isLoggedIn()) {
    switch ($_SESSION['user_role']) {
        case 'admin':
            redirect('admin/dashboard.php');
            break;
        case 'seller':
            redirect('seller/dashboard.php');
            break;
        case 'buyer':
            redirect('buyer/dashboard.php');
            break;
        default:
            redirect('auth/login.php');
    }
}

// If not logged in, show login page
redirect('auth/login.php');
?>
