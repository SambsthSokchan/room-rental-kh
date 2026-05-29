<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';
include '../includes/auth-check.php';
require_once '../class/Room.php';

if ($_SESSION['role'] !== 'student') {
    header("Location: ../");
    exit();
}

$student_id = $_SESSION['user_id'];
$roomObj = new Room();

// Fetch saved rooms
$stmt = $pdo->prepare("SELECT r.*, 
                      (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as cover_image,
                      (SELECT COALESCE(AVG(rating), 5.0) FROM reviews WHERE room_id = r.id) as avg_rating,
                      (SELECT COUNT(*) FROM reviews WHERE room_id = r.id) as review_count
                      FROM saved_rooms s
                      JOIN rooms r ON s.room_id = r.id
                      WHERE s.student_id = ?
                      ORDER BY s.saved_at DESC");
$stmt->execute([$student_id]);
$saved_rooms = $stmt->fetchAll();

// Stats
$stmt_msg = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE sender_id = ?");
$stmt_msg->execute([$student_id]);
$msg_count = $stmt_msg->fetchColumn();

include '../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <p class="section-label">Student Portal</p>
                <h2 class="section-title">Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?></h2>
                <p class="section-subtitle">Manage your favorite rooms and communications with landlords.</p>
            </div>
            <div style="display: flex; gap: 15px;">
                <a href="messages.php" class="btn btn-outline">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    My Messages
                </a>
                <a href="../rooms.php" class="btn btn-primary">Browse More Rooms</a>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="dashboard-stats-grid" style="margin-bottom: 40px;">
            <div class="stat-card" style="--card-color: var(--color-primary);">
                <div class="stat-card-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                </div>
                <div class="stat-card-info">
                    <div class="stat-card-value"><?php echo count($saved_rooms); ?></div>
                    <div class="stat-card-label">Saved Rooms</div>
                </div>
            </div>

            <div class="stat-card" style="--card-color: var(--color-secondary);">
                <div class="stat-card-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                </div>
                <div class="stat-card-info">
                    <div class="stat-card-value"><?php echo $msg_count; ?></div>
                    <div class="stat-card-label">Inquiries Sent</div>
                </div>
            </div>
        </div>

        <!-- Saved Rooms Section -->
        <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 25px;">My Favorite Rooms</h3>
        
        <?php if (count($saved_rooms) > 0): ?>
            <div class="rooms-grid">
                <?php foreach ($saved_rooms as $room): ?>
                    <article class="room-card">
                        <div class="room-card-gallery">
                            <div class="gallery-main">
                                <img src="<?php echo getImageUrl($room['cover_image'] ?? '', $base_url); ?>" alt="<?php echo htmlspecialchars($room['title']); ?>">
                            </div>
                            <span class="room-badge"><?php echo ucfirst($room['type']); ?></span>
                            <div class="room-price-tag">$<?php echo number_format($room['price'], 0); ?><span>/mo</span></div>
                        </div>
                        <div class="room-card-body">
                            <h3 class="room-card-title"><?php echo htmlspecialchars($room['title']); ?></h3>
                            <p class="room-card-location">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                <?php echo htmlspecialchars($room['district']); ?>
                            </p>
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-top: auto; width: 100%; gap: 10px; padding-top: 15px;">
                                <div style="display: flex; gap: 12px; color: var(--color-text-muted); font-size: 13px; font-weight: 500;">
                                    <span style="display: flex; align-items: center; gap: 4px;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="#F59E0B" stroke="#F59E0B" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                        <?php echo number_format($room['avg_rating'], 1); ?>
                                        <span style="color: var(--color-text-faint); margin-left: 2px;">(<?php echo $room['review_count']; ?> Review<?php echo $room['review_count'] == 1 ? '' : 's'; ?>)</span>
                                    </span>
                                </div>
                                <div style="display: flex; gap: 8px;">
                                    <a href="../room-detail.php?id=<?php echo $room['id']; ?>" class="btn btn-primary" style="padding: 8px 12px; font-size: 12px; border-radius: 8px;">View</a>
                                    <button class="btn btn-outline" onclick="toggleFavorite(<?php echo $room['id']; ?>, this)" style="padding: 8px 10px; border-radius: 8px;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="max-width: 500px; margin: 0 auto; padding: 40px; text-align: center; background: var(--color-surface); border: 1.5px dashed var(--color-border); border-radius: var(--radius-2xl);">
                <div style="width: 48px; height: 48px; background: var(--color-surface-2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; color: var(--color-text-faint);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                </div>
                <h4 style="font-family: var(--font-display); font-size: 20px; margin-bottom: 8px;">No saved rooms yet</h4>
                <p style="color: var(--color-text-muted); font-size: 14px; margin-bottom: 24px;">Start browsing and click the heart icon to save rooms you like!</p>
                <a href="../rooms.php" class="btn btn-outline">Browse Rooms</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
