<?php
session_start();
require_once 'includes/db.php';
require_once 'class/Room.php';

$roomObj = new Room();

$filters = [
    'district'  => $_GET['district'] ?? '',
    'type'      => $_GET['type'] ?? '',
    'max_price' => $_GET['max_price'] ?? ''
];

// Simple logic to parse price range if it comes from the select box in index.php
if (strpos($filters['max_price'], 'Under $100') !== false) $filters['max_price'] = 100;
elseif (strpos($filters['max_price'], '$100 – $200') !== false) $filters['max_price'] = 200;
elseif (strpos($filters['max_price'], '$200 – $400') !== false) $filters['max_price'] = 400;
elseif ($filters['max_price'] == '$400+') $filters['max_price'] = 9999;
elseif (!is_numeric($filters['max_price'])) $filters['max_price'] = '';

$rooms = $roomObj->searchRooms($filters);

$page_title = "Search Results";
$root = '';
include 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">Search Results</h2>
                <p class="section-subtitle">Found <?= count($rooms) ?> rooms matching your criteria</p>
            </div>
            <a href="index.php" class="back-link">← Back to Home</a>
        </div>

        <div class="rooms-grid">
            <?php if (count($rooms) > 0): ?>
                <?php foreach ($rooms as $room): 
                    // Fetch up to 4 images for this room
                    $imgStmt = $pdo->prepare("SELECT image_path FROM room_images WHERE room_id = ? LIMIT 4");
                    $imgStmt->execute([$room['id']]);
                    $room['images'] = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
                ?>
                    <article class="room-card" data-id="<?php echo $room['id']; ?>">
                        <div class="room-card-gallery">
                            <div class="gallery-main">
                                <img src="<?php echo getImageUrl($room['images'][0] ?? '', $base_url); ?>" alt="<?php echo htmlspecialchars($room['title']); ?>">
                            </div>
                            
                            <?php if (!empty($room['images'])): ?>
                                <div class="room-card-thumbnails">
                                    <?php foreach ($room['images'] as $index => $img_path): ?>
                                        <div class="card-thumb-item <?php echo $index === 0 ? 'active' : ''; ?>" 
                                             onclick="swapCardImage(<?php echo $room['id']; ?>, '<?php echo getImageUrl($img_path, $base_url); ?>', this)">
                                            <img src="<?php echo getImageUrl($img_path, $base_url); ?>" alt="Thumb">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <span class="room-badge"><?php echo ucfirst($room['type']); ?></span>
                            
                            <div class="room-price-tag">
                                $<?php echo number_format($room['price'], 0); ?>
                                <span>/mo</span>
                            </div>

                            <div class="verified-badge">
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4"><polyline points="20 6 9 17 4 12"/></svg>
                                Verified
                            </div>

                            <button class="room-save" onclick="toggleFavorite(<?php echo $room['id']; ?>, this)">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                            </button>
                        </div>

                        <div class="room-card-body">
                            <h3 class="room-card-title"><?php echo htmlspecialchars($room['title']); ?></h3>
                            <p class="room-card-location">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                <?php echo htmlspecialchars($room['district']); ?>
                            </p>
                            <a href="room-detail.php?id=<?php echo $room['id']; ?>" class="btn btn-view-details">View Details</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 60px;">
                    <p style="font-size: 1.2rem; color: var(--color-text-muted);">No rooms found matching your search. Try adjusting your filters.</p>
                    <a href="index.php" class="btn btn-outline" style="margin-top: 1rem;">View All Rooms</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
