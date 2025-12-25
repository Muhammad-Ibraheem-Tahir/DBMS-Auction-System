<?php
/**
 * User Logout Script
 * Destroys session and redirects to login page
 */

session_start();
require_once '../config/config.php';

// Destroy all session data
session_unset();
session_destroy();

// Redirect to login page
redirect('../auth/login.php');
?>
