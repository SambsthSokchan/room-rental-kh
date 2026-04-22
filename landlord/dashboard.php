<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';
include '../includes/auth-check.php';

// Ensure the user is a landlord
if ($_SESSION['role'] !== 'landlord') {
    header("Location: ../");
    exit();
}

$landlord_id = $_SESSION['user_id'];

// Fetch landlord stats
$stmt = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE landlord_id = ?");
$stmt->execute([$landlord_id]);
$total_rooms = $stmt->fetchColumn();

// Fetch landlord's rooms
$stmt = $pdo->prepare("SELECT r.*, (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as main_image FROM rooms r WHERE landlord_id = ? ORDER BY created_at DESC");
$stmt->execute([$landlord_id]);
$rooms = $stmt->fetchAll();

include '../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <p class="section-label">Landlord Hub</p>
                <h2 class="section-title">Welcome back, <?php echo htmlspecialchars($_SESSION['first_name']); ?></h2>
                <p class="section-subtitle">Manage your properties and respond to potential tenants.</p>
            </div>
            <a href="add-room.php" class="btn btn-primary">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                List New Room
            </a>
        </div>

        <!-- Dashboard Stats -->
        <div class="hero-stats" style="border: none; margin-bottom: 50px;">
            <div class="stat-item"><strong><?php echo $total_rooms; ?></strong><span>Active Listings</span></div>
            <div class="stat-item"><strong>0</strong><span>New Messages</span></div>
            <div class="stat-item"><strong>$0.00</strong><span>Total Revenue</span></div>
        </div>

        <div class="section-header" style="margin-bottom: 30px;">
            <h3 style="font-size: 20px; font-family: var(--font-body); font-weight: 700;">My Listings</h3>
        </div>

        <div class="rooms-grid">
            <?php if (count($rooms) > 0): ?>
                <?php foreach ($rooms as $room): ?>
                    <article class="room-card">
                        <div class="room-card-image">
                            <?php 
                            $img_src = $room['main_image'] ?: '/assets/images/hero.png';
                            if (strpos($img_src, '/') === 0) { $img_src = $base_url . ltrim($img_src, '/'); }
                            ?>
                            <img src="<?php echo $img_src; ?>" alt="<?php echo htmlspecialchars($room['title']); ?>">
                            <span class="room-badge" style="background: <?php echo $room['status'] === 'approved' ? 'var(--color-success)' : ($room['status'] === 'pending' ? 'var(--color-warning)' : 'var(--color-error)'); ?>; color: var(--color-bg);">
                                <?php echo ucfirst($room['status']); ?>
                            </span>
                        </div>
                        <div class="room-card-body">
                            <div class="room-price">$<?php echo number_format($room['price'], 0); ?> <span class="room-price-unit">/ mo</span></div>
                            <div class="room-title"><?php echo htmlspecialchars($room['title']); ?></div>
                            <div class="room-location"><?php echo htmlspecialchars($room['district']); ?></div>
                            
                            <div style="display: flex; gap: 10px; margin-top: 20px;">
                                <a href="../room.php?id=<?php echo $room['id']; ?>" class="btn btn-outline" style="flex: 1; justify-content: center; padding: 10px; font-size: 13px;">View Details</a>
                                <a href="edit-room.php?id=<?php echo $room['id']; ?>" class="btn btn-primary" style="flex: 1; justify-content: center; padding: 10px; font-size: 13px;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 5px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    Edit Room
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="room-card" style="grid-column: 1/-1; padding: 60px; text-align: center; background: var(--color-surface-2);">
                    <div style="width: 64px; height: 64px; background: var(--color-surface); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; color: var(--color-text-faint);">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9,22 9,12 15,12 15,22"/></svg>
                    </div>
                    <h4 style="font-size: 18px; margin-bottom: 10px;">No rooms listed yet</h4>
                    <p style="color: var(--color-text-muted); margin-bottom: 25px;">Start reaching students today by listing your first property.</p>
                    <a href="add-room.php" class="btn btn-primary">Add Your First Room</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
