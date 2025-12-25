<?php
/**
 * Database Configuration and Connection
 * Uses PDO for secure database interactions
 */

// Database configuration constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'auction_system');
define('DB_USER', 'root'); // Default XAMPP user
define('DB_PASS', ''); // Default XAMPP password (empty)

/**
 * Get PDO database connection
 * @return PDO Database connection object
 * @throws PDOException If connection fails
 */
function getDBConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        // Log error and show user-friendly message
        error_log("Database connection failed: " . $e->getMessage());
        die("Database connection failed. Please check your configuration.");
    }
}

/**
 * Execute a prepared statement with parameters
 * @param PDO $pdo Database connection
 * @param string $sql SQL query
 * @param array $params Parameters for prepared statement
 * @return PDOStatement Executed statement
 */
function executeQuery($pdo, $sql, $params = []) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Query execution failed: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Get single row from query
 * @param PDO $pdo Database connection
 * @param string $sql SQL query
 * @param array $params Parameters for prepared statement
 * @return array|null Result row or null
 */
function fetchOne($pdo, $sql, $params = []) {
    $stmt = executeQuery($pdo, $sql, $params);
    return $stmt->fetch();
}

/**
 * Get all rows from query
 * @param PDO $pdo Database connection
 * @param string $sql SQL query
 * @param array $params Parameters for prepared statement
 * @return array Result rows
 */
function fetchAll($pdo, $sql, $params = []) {
    $stmt = executeQuery($pdo, $sql, $params);
    return $stmt->fetchAll();
}

/**
 * Get count from query
 * @param PDO $pdo Database connection
 * @param string $sql SQL query
 * @param array $params Parameters for prepared statement
 * @return int Count result
 */
function fetchCount($pdo, $sql, $params = []) {
    $stmt = executeQuery($pdo, $sql, $params);
    return $stmt->fetchColumn();
}
?>
