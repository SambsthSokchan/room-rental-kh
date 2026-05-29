<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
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
$stmt = $pdo->prepare("SELECT r.*, 
                      (SELECT COALESCE(AVG(rating), 5.0) FROM reviews WHERE room_id = r.id) as avg_rating,
                      (SELECT COUNT(*) FROM reviews WHERE room_id = r.id) as review_count
                      FROM rooms r WHERE r.landlord_id = ? ORDER BY r.created_at DESC");
$stmt->execute([$landlord_id]);
$rooms_raw = $stmt->fetchAll();
$rooms = [];

foreach ($rooms_raw as $room) {
    $imgStmt = $pdo->prepare("SELECT image_path FROM room_images WHERE room_id = ? LIMIT 4");
    $imgStmt->execute([$room['id']]);
    $room['images'] = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
    $rooms[] = $room;
}

// Fetch real inquiry count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ?");
$stmt->execute([$landlord_id]);
$total_inquiries = $stmt->fetchColumn();

// Fetch total saves for landlord's rooms
$stmt = $pdo->prepare("SELECT COUNT(s.id) FROM saved_rooms s JOIN rooms r ON s.room_id = r.id WHERE r.landlord_id = ?");
$stmt->execute([$landlord_id]);
$total_saves = $stmt->fetchColumn();

include '../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <p class="section-label">Landlord Control Room</p>
                <h2 class="section-title">Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?></h2>
                <p class="section-subtitle">Monitor your listings, tracking performance and student inquiries.</p>
            </div>
            <div style="display: flex; gap: 15px;">

                <a href="add-room.php" class="btn btn-primary" style="border-radius: var(--radius-lg);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        style="margin-right: 8px;">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    List New Room
                </a>
            </div>
        </div>

        <!-- Dashboard Stats -->
        <div class="dashboard-stats-grid">
            <div class="stat-card" style="--card-color: var(--color-primary);">
                <div class="stat-card-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                        <polyline points="9,22 9,12 15,12 15,22" />
                    </svg>
                </div>
                <div class="stat-card-info">
                    <div class="stat-card-value"><?php echo number_format($total_rooms); ?></div>
                    <div class="stat-card-label">Active Listings</div>
                </div>
            </div>

            <a href="messages.php" class="stat-card"
                style="--card-color: var(--color-secondary); text-decoration: none; display: flex; align-items: center;">
                <div class="stat-card-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="22 12 16 12 14 15 10 15 8 12 2 12" />
                        <path
                            d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z" />
                    </svg>
                </div>
                <div class="stat-card-info">
                    <div class="stat-card-value"><?php echo number_format($total_inquiries); ?></div>
                    <div class="stat-card-label">Inquiries</div>
                </div>
            </a>

            <div class="stat-card" style="--card-color: var(--color-error);">
                <div class="stat-card-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path
                            d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
                    </svg>
                </div>
                <div class="stat-card-info">
                    <div class="stat-card-value"><?php echo number_format($total_saves); ?></div>
                    <div class="stat-card-label">Total Saves</div>
                </div>
            </div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h3 style="font-size: 20px; font-family: var(--font-body); font-weight: 700;">Property Management</h3>
            <p style="font-size: 13px; color: var(--color-text-muted);">Showing all your properties in Phnom Penh</p>
        </div>

        <div class="rooms-grid">
            <?php if (count($rooms) > 0): ?>
                <?php foreach ($rooms as $room): ?>
                    <article class="room-card">
                        <div class="room-card-gallery">
                            <div class="gallery-main">
                                <img src="<?php echo getImageUrl($room['images'][0] ?? '', $base_url); ?>"
                                    alt="<?php echo htmlspecialchars($room['title']); ?>">
                            </div>
                            <div class="gallery-side">
                                <?php for ($i = 1; $i < 4; $i++): ?>
                                    <div class="gallery-side-item">
                                        <img src="<?php echo getImageUrl($room['images'][$i] ?? ($room['images'][0] ?? ''), $base_url); ?>"
                                            alt="Room view">
                                    </div>
                                <?php endfor; ?>
                            </div>

                            <span class="room-badge"
                                style="background: <?php echo $room['status'] === 'approved' ? 'var(--color-success)' : ($room['status'] === 'pending' ? 'var(--color-warning)' : 'var(--color-error)'); ?>; color: var(--color-bg); font-weight: 700; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                                <?php echo ucfirst($room['status']); ?>
                            </span>
                            <div class="room-price-tag">
                                $<?php echo number_format($room['price'], 0); ?>
                                <span>/mo</span>
                            </div>

                            <div class="verified-badge">
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="4">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                                Verified
                            </div>
                        </div>
                        <div class="room-card-body">
                            <h3 class="room-card-title"><?php echo htmlspecialchars($room['title']); ?></h3>
                            <p class="room-card-location">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                    <circle cx="12" cy="10" r="3" />
                                </svg>
                                <?php echo htmlspecialchars($room['district']); ?>
                            </p>

                            <div
                                style="display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 10px; margin-bottom: 15px;">
                                <div
                                    style="display: flex; gap: 12px; color: var(--color-text-muted); font-size: 13px; font-weight: 500;">
                                    <span style="display: flex; align-items: center; gap: 4px;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="#F59E0B" stroke="#F59E0B"
                                            stroke-width="2">
                                            <polygon
                                                points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                                        </svg>
                                        <?php echo number_format($room['avg_rating'], 1); ?>
                                        <span
                                            style="color: var(--color-text-faint); margin-left: 2px;">(<?php echo $room['review_count']; ?>
                                            Review<?php echo $room['review_count'] == 1 ? '' : 's'; ?>)</span>
                                    </span>
                                </div>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px;">
                                <a href="../room-detail.php?id=<?php echo $room['id']; ?>" class="btn btn-outline"
                                    style="justify-content: center; padding: 10px; font-size: 13px; border-radius: 14px;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" style="margin-right: 4px;">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    View
                                </a>
                                <a href="edit-room.php?id=<?php echo $room['id']; ?>" class="btn btn-primary"
                                    style="justify-content: center; padding: 10px; font-size: 13px; border-radius: 14px; box-shadow: 0 4px 10px var(--color-primary-highlight);">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" style="margin-right: 4px;">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                        <path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                                    </svg>
                                    Edit
                                </a>
                                <button onclick="deleteRoom(<?php echo $room['id']; ?>)" class="btn btn-outline"
                                    style="justify-content: center; padding: 10px; font-size: 13px; border-radius: 14px; color: var(--color-error); border-color: rgba(239, 68, 68, 0.2); background: rgba(239, 68, 68, 0.05);">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" style="margin-right: 4px;">
                                        <polyline points="3 6 5 6 21 6" />
                                        <path
                                            d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                        <line x1="10" y1="11" x2="10" y2="17" />
                                        <line x1="14" y1="11" x2="14" y2="17" />
                                    </svg>
                                    Delete
                                </button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="room-card"
                    style="grid-column: 1/-1; padding: 60px; text-align: center; background: var(--color-surface-2);">
                    <div
                        style="width: 64px; height: 64px; background: var(--color-surface); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; color: var(--color-text-faint);">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                            <polyline points="9,22 9,12 15,12 15,22" />
                        </svg>
                    </div>
                    <h4 style="font-size: 18px; margin-bottom: 10px;">No rooms listed yet</h4>
                    <p style="color: var(--color-text-muted); margin-bottom: 25px;">Start reaching students today by listing
                        your first property.</p>
                    <a href="add-room.php" class="btn btn-primary">Add Your First Room</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
    function deleteRoom(roomId) {
        if (confirm("Are you sure you want to delete this room? This action cannot be undone, and all associated messages and saves will be removed.")) {
            const formData = new FormData();
            formData.append('room_id', roomId);

            fetch('delete-room.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.showToast(data.message, 'success');
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        window.showToast(data.message, 'error');
                    }
                })
                .catch(error => {
                    window.showToast('Something went wrong. Please try again.', 'error');
                });
        }
    }
</script>

<?php include '../includes/footer.php'; ?>