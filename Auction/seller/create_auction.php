<?php
/**
 * Create Auction - Seller Panel
 * Allow sellers to create new auctions with multiple images and bid increment
 */

session_start();
require_once '../config/config.php';
require_once '../config/db.php';

// Check if seller is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'seller') {
    redirect('../auth/login.php');
}

$userId = $_SESSION['user_id'];
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $basePrice = (float)($_POST['base_price'] ?? 0);
    $bidIncrement = (float)($_POST['bid_increment'] ?? 5.00);
    $startTime = $_POST['start_time'] ?? '';
    $endTime = $_POST['end_time'] ?? '';
    $images = $_FILES['images'] ?? null;

    // Validation
    if (empty($title)) {
        $errors[] = 'Title is required';
    }

    if (empty($description)) {
        $errors[] = 'Description is required';
    }

    if ($basePrice <= 0) {
        $errors[] = 'Base price must be greater than 0';
    }

    if ($bidIncrement <= 0) {
        $errors[] = 'Bid increment must be greater than 0';
    }

    if (empty($startTime) || empty($endTime)) {
        $errors[] = 'Start and end times are required';
    } elseif (strtotime($startTime) >= strtotime($endTime)) {
        $errors[] = 'End time must be after start time';
    } elseif (strtotime($startTime) <= time()) {
        $errors[] = 'Start time must be in the future';
    }

    // Multiple images validation
    $imagePaths = [];
    if ($images && is_array($images['name'])) {
        $uploadDir = '../uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        foreach ($images['name'] as $key => $name) {
            if ($images['error'][$key] === UPLOAD_ERR_OK && !empty($name)) {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                if (!in_array($images['type'][$key], $allowedTypes)) {
                    $errors[] = "Invalid image type for $name. Only JPEG, PNG, and GIF are allowed.";
                } elseif ($images['size'][$key] > 5 * 1024 * 1024) { // 5MB
                    $errors[] = "Image $name size must be less than 5MB";
                } else {
                    $imageName = uniqid() . '_' . basename($name);
                    $imagePath = $uploadDir . $imageName;
                    if (move_uploaded_file($images['tmp_name'][$key], $imagePath)) {
                        $imagePaths[] = $imageName; // Store relative path
                    } else {
                        $errors[] = "Failed to upload image $name";
                    }
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo = getDBConnection();

            // Insert auction
            $stmt = $pdo->prepare("
                INSERT INTO auctions (seller_id, title, description, base_price, current_price, bid_increment, start_time, end_time, image, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $result = $stmt->execute([$userId, $title, $description, $basePrice, $basePrice, $bidIncrement, $startTime, $endTime, implode(',', $imagePaths)]);

            if ($result) {
                $success = 'Auction created successfully! It will be reviewed by an admin before going live.';
                // Reset form
                $title = $description = $startTime = $endTime = '';
                $basePrice = $bidIncrement = 0;
            } else {
                $errors[] = 'Failed to create auction';
            }
        } catch (Exception $e) {
            $errors[] = 'Failed to create auction';
            error_log("Create auction error: " . $e->getMessage());
        }
    }
}

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="main-content">
    <div class="page-header">
        <h1>Create New Auction</h1>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo sanitize($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo sanitize($success); ?></div>
    <?php endif; ?>

    <div class="dashboard-card">
        <form method="POST" action="" enctype="multipart/form-data" class="filters-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="title">Auction Title</label>
                    <input type="text" id="title" name="title" value="<?php echo sanitize($title); ?>" required>
                </div>
                <div class="form-group">
                    <label for="base_price">Base Price ($)</label>
                    <input type="number" id="base_price" name="base_price" step="0.01" min="0.01" value="<?php echo $basePrice > 0 ? $basePrice : ''; ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="bid_increment">Bid Increment ($)</label>
                    <input type="number" id="bid_increment" name="bid_increment" step="0.01" min="0.01" value="<?php echo $bidIncrement > 0 ? $bidIncrement : '5.00'; ?>" required>
                    <small>Minimum amount each bid must increase by</small>
                </div>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" required><?php echo sanitize($description); ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="start_time">Start Time</label>
                    <input type="datetime-local" id="start_time" name="start_time" value="<?php echo $startTime; ?>" required>
                </div>
                <div class="form-group">
                    <label for="end_time">End Time</label>
                    <input type="datetime-local" id="end_time" name="end_time" value="<?php echo $endTime; ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="images">Auction Images</label>
                <div class="upload-area" id="upload-area">
                    <p>Drag & drop images here or click to select</p>
                    <input type="file" id="auction-images" name="images[]" accept="image/*" multiple style="display: none;">
                    <small>Max 5 images, 5MB each. JPEG, PNG, GIF only.</small>
                </div>
                <div id="image-preview"></div>
            </div>

            <button type="submit" class="btn btn-primary">Create Auction</button>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
