<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'includes/db.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$room_id = $_GET['id'];

// Fetch room details and landlord info
$stmt = $pdo->prepare("SELECT r.*, u.first_name, u.last_name, u.phone, u.university as landlord_uni FROM rooms r JOIN users u ON r.landlord_id = u.id WHERE r.id = ?");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    die("Room not found!");
}

// Fetch all images for this room
$stmt = $pdo->prepare("SELECT image_path FROM room_images WHERE room_id = ?");
$stmt->execute([$room_id]);
$images = $stmt->fetchAll();

include 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="room-details-grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 40px;">
            
            <!-- Left Column: Media & Description -->
            <div class="room-main">
                <div class="room-gallery" style="margin-bottom: 40px;">
                    <!-- Main Image -->
                    <div class="hero-image" style="aspect-ratio: 16/9; margin-bottom: 15px;">
                        <?php 
                        $img_src = !empty($images) ? $images[0]['image_path'] : '/assets/images/hero.png';
                        if (strpos($img_src, '/') === 0) { $img_src = $base_url . ltrim($img_src, '/'); }
                        ?>
                        <img id="main-gallery-img" src="<?php echo $img_src; ?>" alt="<?php echo htmlspecialchars($room['title']); ?>">
                    </div>
                    
                    <!-- Thumbnails -->
                    <div style="display: flex; gap: 10px; overflow-x: auto; padding-bottom: 10px;">
                        <?php foreach ($images as $img): 
                            $thumb_src = $img['image_path'];
                            if (strpos($thumb_src, '/') === 0) { $thumb_src = $base_url . ltrim($thumb_src, '/'); }
                        ?>
                            <div class="glass-card" style="width: 100px; height: 70px; flex-shrink: 0; cursor: pointer; overflow: hidden; padding: 2px;" onclick="document.getElementById('main-gallery-img').src='<?php echo $thumb_src; ?>'">
                                <img src="<?php echo $thumb_src; ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="room-info-card" style="margin-bottom: 40px;">
                    <h1 class="section-title" style="font-size: 36px; margin-bottom: 15px;"><?php echo htmlspecialchars($room['title']); ?></h1>
                    <div class="room-location" style="font-size: 16px; margin-bottom: 25px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <?php echo htmlspecialchars($room['address'] . ', ' . $room['district']); ?>
                    </div>
                    
                    <div style="display: flex; gap: 15px; margin-bottom: 30px;">
                        <div class="feature-tag" style="padding: 8px 16px; font-size: 14px;"><?php echo ucfirst($room['type']); ?></div>
                        <div class="feature-tag" style="padding: 8px 16px; font-size: 14px;">Verified Listing</div>
                    </div>

                    <h3 style="font-size: 20px; font-family: var(--font-body); font-weight: 700; margin-bottom: 15px;">Description</h3>
                    <p style="color: var(--color-text-muted); line-height: 1.8; white-space: pre-wrap;"><?php echo htmlspecialchars($room['description']); ?></p>
                </div>
            </div>

            <!-- Right Column: Pricing & Contact -->
            <div class="room-sidebar">
                <div class="room-card" style="padding: 30px; position: sticky; top: 120px;">
                    <div class="room-price" style="font-size: 32px; margin-bottom: 20px;">
                        $<?php echo number_format($room['price'], 0); ?> 
                        <span class="room-price-unit" style="font-size: 16px;">/ month</span>
                    </div>

                    <div style="margin: 25px 0; padding-top: 25px; border-top: 1px solid var(--color-divider);">
                        <p style="font-size: 12px; color: var(--color-text-muted); text-transform: uppercase; font-weight: 700; margin-bottom: 15px;">LANDLORD</p>
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div style="width: 50px; height: 50px; background: var(--color-primary-highlight); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; color: var(--color-primary);">
                                <?php echo substr($room['first_name'], 0, 1) . substr($room['last_name'], 0, 1); ?>
                            </div>
                            <div>
                                <h4 style="font-size: 16px; font-family: var(--font-body);"><?php echo htmlspecialchars($room['first_name'] . ' ' . $room['last_name']); ?></h4>
                                <p style="font-size: 13px; color: var(--color-text-muted);">Member since <?php echo date("Y"); ?></p>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $room['landlord_id']): ?>
                        <a href="landlord/edit-room.php?id=<?php echo $room['id']; ?>" class="btn btn-outline" style="width: 100%; justify-content: center; padding: 15px; margin-bottom: 30px; border-color: var(--color-primary); color: var(--color-primary);">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            Edit This Listing
                        </a>
                    <?php endif; ?>

                    <button class="btn btn-primary" style="width: 100%; justify-content: center; padding: 15px; margin-bottom: 15px;" onclick="openModal('contact')">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        Send Message
                    </button>
                    
                    <a href="tel:<?php echo $room['phone']; ?>" class="btn btn-outline" style="width: 100%; justify-content: center; padding: 15px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        Call Landlord
                    </a>

                    <div style="text-align: center; margin-top: 20px;">
                        <button style="color: var(--color-text-muted); font-size: 14px; font-weight: 500;" onclick="window.showToast('❤️ Room saved to favorites!')">
                            Add to Favorites
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
