<?php
/**
 * Send Message API - Real-Time Chat Submission Endpoint
 * Handles AJAX message sending for auction chats
 * Validates chat access and inserts message securely
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Security: Check if buyer is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'buyer') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

header('Content-Type: application/json');

// Get POST data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$chat_id = (int)($_POST['chat_id'] ?? 0);
$message = trim(sanitize($_POST['message'] ?? ''));

if ($chat_id <= 0 || empty($message) || strlen($message) > 1000) {
    echo json_encode(['success' => false, 'message' => 'Invalid chat ID or message too long/short.']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $pdo = getDBConnection();

    // Verify user is part of the chat (buyer)
    $chat = fetchOne($pdo, "
        SELECT id
        FROM chats
        WHERE id = ? AND buyer_id = ?
    ", [$chat_id, $user_id]);

    if (!$chat) {
        echo json_encode(['success' => false, 'message' => 'Chat not found or access denied.']);
        exit;
    }

    // Insert message
    executeQuery($pdo, "
        INSERT INTO messages (chat_id, sender_id, message, sent_at)
        VALUES (?, ?, ?, NOW())
    ", [$chat_id, $user_id, $message]);

    // Success response
    echo json_encode([
        'success' => true,
        'message' => 'Message sent successfully!',
        'sent_at' => date('Y-m-d H:i:s'),
        'id' => $pdo->lastInsertId()
    ]);

} catch (Exception $e) {
    error_log("Send message error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to send message. Please try again.']);
}
?>
