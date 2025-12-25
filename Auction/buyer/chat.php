<?php
/**
 * Chat with Seller - Buyer Panel
 * Real-time chat for auction-specific communication
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Check if buyer is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'buyer') {
    redirect('../auth/login.php');
}

$userId = $_SESSION['user_id'];
$auctionId = (int)($_GET['auction_id'] ?? 0);
$chat = null;
$messages = [];
$error = '';

if ($auctionId > 0) {
    try {
        $pdo = getDBConnection();

        // Get auction details
        $auction = fetchOne($pdo, "
            SELECT a.id, a.title, u.first_name, u.last_name
            FROM auctions a
            JOIN users u ON a.seller_id = u.id
            WHERE a.id = ?
        ", [$auctionId]);

        if (!$auction) {
            $error = 'Auction not found.';
        } else {
            // Get or create chat
            $chat = fetchOne($pdo, "
                SELECT c.id, c.auction_id, c.buyer_id, c.seller_id
                FROM chats c
                WHERE c.auction_id = ? AND c.buyer_id = ?
            ", [$auctionId, $userId]);

            if (!$chat) {
                // Create chat if doesn't exist
                executeQuery($pdo, "
                    INSERT INTO chats (auction_id, buyer_id, seller_id, created_at)
                    VALUES (?, ?, ?, NOW())
                ", [$auctionId, $userId, $auction['seller_id']]);
                $chat = fetchOne($pdo, "
                    SELECT c.id, c.auction_id, c.buyer_id, c.seller_id
                    FROM chats c
                    WHERE c.auction_id = ? AND c.buyer_id = ?
                ", [$auctionId, $userId]);
            }

            // Get messages
            $messages = fetchAll($pdo, "
                SELECT m.id, m.message, m.sent_at, u.first_name, u.last_name, u.role, m.sender_id
                FROM messages m
                JOIN users u ON m.sender_id = u.id
                WHERE m.chat_id = ?
                ORDER BY m.sent_at ASC
                LIMIT 100
            ", [$chat['id']]);
        }
    } catch (Exception $e) {
        $error = 'Failed to load chat.';
        error_log("Load chat error: " . $e->getMessage());
    }
} else {
    $error = 'Invalid auction ID.';
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>Chat with Seller</h1>
        <a href="auction_details.php?id=<?php echo $auctionId; ?>" class="btn btn-secondary">Back to Auction</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo sanitize($error); ?></div>
    <?php else: ?>
        <div class="dashboard-card">
            <h2><?php echo sanitize($auction['title']); ?> - Chat with <?php echo sanitize($auction['first_name'] . ' ' . $auction['last_name']); ?></h2>

            <div class="chat-container" data-chat-id="<?php echo $chat['id']; ?>">
                <div id="messages-list">
                    <?php if (!empty($messages)): ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="message <?php echo $msg['sender_id'] === $userId ? 'sent' : 'received'; ?>">
                                <div><?php echo sanitize($msg['message']); ?></div>
                                <div class="message-time"><?php echo date('M d, H:i', strtotime($msg['sent_at'])); ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="message received">
                            <div>Welcome! Start chatting with the seller.</div>
                            <div class="message-time"><?php echo date('M d, H:i'); ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <form id="chat-form" method="POST" action="">
                <input type="hidden" name="chat_id" value="<?php echo $chat['id']; ?>">
                <div class="chat-input">
                    <input type="text" id="message-input" name="message" placeholder="Type your message..." maxlength="1000" required>
                    <button type="submit" class="btn btn-primary">Send</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
// Set current user ID for JS
window.currentUserId = <?php echo $userId; ?>;
</script>

<?php include '../includes/footer.php'; ?>
