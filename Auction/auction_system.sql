-- Real-Time Auction System Database Schema
-- Compatible with MySQL 8+ and phpMyAdmin

-- Create database
CREATE DATABASE IF NOT EXISTS auction_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE auction_system;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'seller', 'buyer') NOT NULL DEFAULT 'buyer',
    is_banned BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_created_at (created_at)
);

-- Auctions table
CREATE TABLE auctions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    base_price DECIMAL(10,2) NOT NULL,
    current_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    bid_increment DECIMAL(10,2) NOT NULL DEFAULT 5.00,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    status ENUM('active', 'closed', 'sold') NOT NULL DEFAULT 'active',
    image TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_seller_id (seller_id),
    INDEX idx_status (status),
    INDEX idx_end_time (end_time),
    INDEX idx_start_time (start_time),
    INDEX idx_created_at (created_at)
);

-- Bids table
CREATE TABLE bids (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    auction_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    bid_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (auction_id) REFERENCES auctions(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_auction_id (auction_id),
    INDEX idx_bid_time (bid_time),
    UNIQUE KEY unique_bid (user_id, auction_id, amount) -- Prevent duplicate bids
);

-- Chats table
CREATE TABLE chats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    auction_id INT NOT NULL,
    buyer_id INT NOT NULL,
    seller_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (auction_id) REFERENCES auctions(id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_auction_id (auction_id),
    INDEX idx_buyer_id (buyer_id),
    INDEX idx_seller_id (seller_id),
    UNIQUE KEY unique_chat (auction_id, buyer_id, seller_id)
);

-- Messages table
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chat_id INT NOT NULL,
    sender_id INT NOT NULL,
    message TEXT NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (chat_id) REFERENCES chats(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_chat_id (chat_id),
    INDEX idx_sender_id (sender_id),
    INDEX idx_sent_at (sent_at)
);

-- Admin logs table
CREATE TABLE admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin_id (admin_id),
    INDEX idx_created_at (created_at)
);

-- Insert dummy data

-- Users (passwords are hashed with password_hash() - 'password' for all)
INSERT INTO users (email, password, first_name, last_name, role, is_banned) VALUES
('admin@auction.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System', 'Admin', 'admin', FALSE),
('seller1@auction.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Seller', 'seller', FALSE),
('seller2@auction.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane', 'Seller', 'seller', FALSE),
('buyer1@auction.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alice', 'Buyer', 'buyer', FALSE),
('buyer2@auction.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bob', 'Buyer', 'buyer', FALSE),
('buyer3@auction.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Charlie', 'Buyer', 'buyer', FALSE);

-- Auctions
INSERT INTO auctions (seller_id, title, description, base_price, current_price, bid_increment, start_time, end_time, status, image) VALUES
(2, 'Vintage Watch', 'A beautiful vintage watch in excellent condition.', 100.00, 150.00, 5.00, '2023-01-01 10:00:00', '2023-12-31 23:59:59', 'active', 'watch.jpg'),
(2, 'Antique Vase', 'Rare antique vase from the 18th century.', 200.00, 250.00, 10.00, '2023-01-01 10:00:00', '2023-12-31 23:59:59', 'active', 'vase.jpg'),
(3, 'Classic Car Model', 'Detailed model of a classic sports car.', 50.00, 75.00, 5.00, '2023-01-01 10:00:00', '2023-12-31 23:59:59', 'active', 'car.jpg');

-- Bids
INSERT INTO bids (user_id, auction_id, amount, bid_time) VALUES
(4, 1, 120.00, '2023-06-01 12:00:00'),
(5, 1, 130.00, '2023-06-01 12:05:00'),
(6, 1, 150.00, '2023-06-01 12:10:00'),
(4, 2, 220.00, '2023-06-01 13:00:00'),
(5, 2, 250.00, '2023-06-01 13:05:00'),
(4, 3, 60.00, '2023-06-01 14:00:00'),
(6, 3, 75.00, '2023-06-01 14:05:00');

-- Chats
INSERT INTO chats (auction_id, buyer_id, seller_id) VALUES
(1, 4, 2),
(2, 5, 2),
(3, 6, 3);

-- Messages
INSERT INTO messages (chat_id, sender_id, message, sent_at) VALUES
(1, 4, 'Is this watch still available?', '2023-06-01 15:00:00'),
(1, 2, 'Yes, bidding is still open.', '2023-06-01 15:05:00'),
(2, 5, 'Can you provide more details about the vase?', '2023-06-01 16:00:00'),
(2, 2, 'It\'s in perfect condition with no cracks.', '2023-06-01 16:05:00'),
(3, 6, 'Is shipping included?', '2023-06-01 17:00:00'),
(3, 3, 'Yes, free shipping worldwide.', '2023-06-01 17:05:00');

-- Admin logs
INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES
(1, 'User banned', 'Banned user ID 5', '127.0.0.1'),
(1, 'Auction deleted', 'Deleted auction ID 4', '127.0.0.1'),
(1, 'System maintenance', 'Performed routine maintenance', '127.0.0.1');
