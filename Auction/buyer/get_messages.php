<?php
/**
 * Get Messages API - Real-Time Chat Polling Endpoint
 * Returns messages for a specific chat with sender info and timestamps
 * Used for live chat updates without page reload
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

$chat_id = (int)($_GET['chat_id'] ?? 0);

if ($chat_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid chat ID.']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $pdo = getDBConnection();

    // Verify user is part of the chat (buyer or seller, but since buyer role, check buyer_id)
    $chat = fetchOne($pdo, "
        SELECT c.id, c.auction_id, c.buyer_id, c.seller_id
        FROM chats c
        WHERE c.id = ? AND c.buyer_id = ?
    ", [$chat_id, $user_id]);

    if (!$chat) {
        echo json_encode(['success' => false, 'message' => 'Chat not found or access denied.']);
        exit;
    }

    // Fetch messages with sender info, ordered by time ASC
    $messages = fetchAll($pdo, "
        SELECT m.id, m.message, m.sent_at, u.first_name, u.last_name, u.role, m.sender_id
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.chat_id = ?
        ORDER BY m.sent_at ASC
        LIMIT 100  -- Limit for performance
    ", [$chat_id]);

    // Format for JS (escape message for XSS)
    $formattedMessages = array_map(function($msg) {
        return [
            'id' => (int)$msg['id'],
            'message' => sanitize($msg['message']),
            'sent_at' => $msg['sent_at'],
            'sender_id' => (int)$msg['sender_id'],
            'sender_name' => sanitize($msg['first_name'] . ' ' . $msg['last_name']),
            'role' => $msg['role']
        ];
    }, $messages);

    echo json_encode([
        'success' => true,
        'messages' => $formattedMessages,
        'total' => count($messages)
    ]);

} catch (Exception $e) {
    error_log("Get messages error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load messages.']);
}
?>
