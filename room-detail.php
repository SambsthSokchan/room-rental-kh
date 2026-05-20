<?php
session_start();
require_once 'includes/db.php';
require_once 'class/Room.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$roomObj = new Room();
$room = $roomObj->getRoomById($id);

if (!$room) {
    die("Room not found!");
}

$images = $roomObj->getRoomImages($id);
$page_title = $room['title'];
$root = '';
include 'includes/header.php';

?>

<section class="section">
    <div class="container">
        <a href="index.php" class="back-link">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Back to All Rooms
        </a>

        <div class="room-detail-grid">
            <!-- LEFT COLUMN: IMAGES & DESCRIPTION -->
            <div class="room-images">
                <?php if (!empty($images)): ?>
                    <?php $main_img_url = getImageUrl($images[0]['image_path'], $base_url); ?>
                    <div class="room-main-image-container">
                        <img src="<?= $main_img_url ?>" id="main-room-image" class="room-images-main" alt="<?= htmlspecialchars($room['title']) ?>">
                    </div>
                    
                    <?php if (!empty($images)): ?>
                        <div class="room-thumbnails">
                            <?php foreach ($images as $index => $img): ?>
                                <?php $thumb_url = getImageUrl($img['image_path'], $base_url); ?>
                                <div class="thumb-item <?= $index === 0 ? 'active' : '' ?>" onclick="swapMainImage('<?= $thumb_url ?>', this)">
                                    <img src="<?= $thumb_url ?>" alt="Room Thumbnail">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <script>
                    function swapMainImage(src, thumb) {
                        document.getElementById('main-room-image').src = src;
                        document.querySelectorAll('.thumb-item').forEach(el => el.classList.remove('active'));
                        thumb.classList.add('active');
                    }
                    </script>
                <?php else: ?>
                    <div style="aspect-ratio: 16/9; background: var(--color-surface-2); border-radius: var(--radius-xl); display: flex; align-items: center; justify-content: center; color: var(--color-text-muted); font-size: 18px;">
                        🏠 No Image Provided
                    </div>
                <?php endif; ?>

                <div class="room-info-box">
                    <h3>Description</h3>
                    <p style="line-height: 1.8; color: var(--color-text-muted);">
                        <?= nl2br(htmlspecialchars($room['description'])) ?>
                    </p>
                </div>
            </div>

            <!-- RIGHT COLUMN: INFO & CONTACT -->
            <div class="room-info">
                <div class="room-header">
                    <span class="room-type-tag"><?= htmlspecialchars($room['type']) ?></span>
                    <h1 class="section-title" style="margin-bottom: 15px; font-size: 36px;"><?= htmlspecialchars($room['title']) ?></h1>
                    <div class="room-price-large">$<?= number_format($room['price'], 0) ?><span>/month</span></div>
                </div>

                <div class="room-info-box">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                        <h3 style="font-size: 20px;">Property Details</h3>
                        <span style="font-size: 10px; font-weight: 800; background: var(--color-surface-2); padding: 4px 10px; border-radius: 6px; color: var(--color-text-muted); border: 1px solid var(--color-border);">ID: #<?= str_pad($room['id'], 4, '0', STR_PAD_LEFT) ?></span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);">
                        <div class="info-item">
                            <div class="info-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            </div>
                            <div class="info-content">
                                <h4>District</h4>
                                <p><?= htmlspecialchars($room['district']) ?></p>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9,22 9,12 15,12 15,22"/></svg>
                            </div>
                            <div class="info-content">
                                <h4>Address</h4>
                                <p><?= htmlspecialchars($room['address']) ?></p>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 30px; padding-top: 25px; border-top: 1px solid var(--color-divider);">
                        <h4 style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--color-text-faint); margin-bottom: 20px;">Standard Amenities</h4>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div style="display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; color: var(--color-text);">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                High-speed WiFi
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; color: var(--color-text);">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                24/7 Security
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; color: var(--color-text);">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                Clean Water
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; color: var(--color-text);">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                Stable Power
                            </div>
                        </div>
                    </div>
                </div>

                <div class="landlord-contact">
                    <div class="landlord-header">
                        <div class="landlord-avatar">
                            <?= strtoupper(substr($room['first_name'], 0, 1)) ?>
                        </div>
                        <div class="landlord-meta">
                            <h4><?= htmlspecialchars($room['first_name'] . ' ' . $room['last_name']) ?></h4>
                            <p>Verified Professional Landlord</p>
                        </div>
                    </div>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="tel:<?= $room['phone'] ?>" class="contact-button" style="text-decoration: none; margin-bottom: 12px;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            Call Landlord: <?= htmlspecialchars($room['phone']) ?>
                        </a>
                        
                        <button onclick="openModal('message')" class="btn btn-outline" style="width: 100%; justify-content: center; border-radius: var(--radius-lg); padding: var(--space-4);">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            Send Message
                        </button>

                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <div style="margin-top: 30px; padding-top: 25px; border-top: 2px dashed var(--color-border);">
                                <p style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--color-error); margin-bottom: 15px; letter-spacing: 0.1em;">Admin Controls</p>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                    <?php if ($room['status'] === 'pending'): ?>
                                        <form action="admin/process-room.php" method="POST">
                                            <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                                            <button type="submit" name="action" value="approve" class="btn btn-primary" style="width: 100%; background: var(--color-success); border: none;">Approve</button>
                                        </form>
                                    <?php endif; ?>
                                    <form action="admin/process-room.php" method="POST" onsubmit="return confirm('Delete this room permanently?');">
                                        <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                                        <button type="submit" name="action" value="delete" class="btn btn-outline" style="width: 100%; color: var(--color-error); border-color: var(--color-error);">Delete</button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 15px; background: var(--color-surface-2); border-radius: var(--radius-lg);">
                            <p style="font-size: 13px; color: var(--color-text-muted); margin-bottom: 15px;">Want to contact the landlord?</p>
                            <a href="auth/login.php" class="btn btn-primary" style="width: 100%; justify-content: center;">Sign In to Inquire</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Message Modal -->
<?php if (isset($_SESSION['user_id'])): ?>
<div class="modal-overlay" id="modal-message">
    <div class="modal" style="max-width: 450px;">
        <div class="modal-header">
            <h3>Contact Landlord</h3>
            <button class="modal-close" onclick="closeModal('message')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <form id="message-form">
                <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                <input type="hidden" name="receiver_id" value="<?= $room['landlord_id'] ?>">
                
                <div class="form-group">
                    <label>Inquiry for: <?= htmlspecialchars($room['title']) ?></label>
                    <textarea name="message" class="form-control" rows="5" placeholder="Type your message to the landlord..." required style="width: 100%; padding: 15px; border-radius: var(--radius-lg); border: 1px solid var(--color-border); background: var(--color-surface-2); font-family: inherit; resize: none;"></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; border-radius: var(--radius-lg); justify-content: center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                    Send Message Now
                </button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
