<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include 'includes/db.php';
require_once 'class/Room.php';

$roomObj = new Room();

$district = $_GET['district'] ?? '';
$type = $_GET['type'] ?? '';
$min_price = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (int)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (int)$_GET['max_price'] : 500;

// Search with all filters
$rooms_raw = $roomObj->searchRooms($district, $max_price, $type, $min_price);

$rooms = [];
foreach ($rooms_raw as $room) {
    $imgStmt = $pdo->prepare("SELECT image_path FROM room_images WHERE room_id = ? LIMIT 4");
    $imgStmt->execute([$room['id']]);
    $room['images'] = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
    $rooms[] = $room;
}

// Get saved rooms for current user
$saved_room_ids = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT room_id FROM saved_rooms WHERE student_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $saved_room_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

include 'includes/header.php';
?>

<style>
    .price-range-container { margin-bottom: 30px; }
    .price-inputs { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; gap: 10px; }
    .price-field { background: var(--color-surface-2); border: 1.5px solid var(--color-divider); border-radius: 10px; padding: 10px; flex: 1; text-align: center; }
    .price-field span { display: block; font-size: 10px; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 2px; }
    .price-field input { border: none; background: transparent; width: 100%; text-align: center; font-weight: 700; color: var(--color-text); font-family: var(--font-body); outline: none; }
    
    .range-slider { height: 6px; background: var(--color-divider); border-radius: 3px; position: relative; margin: 0 10px; }
    .range-fill { position: absolute; height: 100%; background: var(--color-primary); border-radius: 3px; z-index: 1; }
    
    .range-input-container { position: relative; height: 6px; width: 100%; }
    .range-input-container input { position: absolute; width: 100%; top: -7px; left: 0; background: none; pointer-events: none; -webkit-appearance: none; appearance: none; z-index: 2; margin: 0; }
    .range-input-container input::-webkit-slider-thumb { height: 20px; width: 20px; border-radius: 50%; pointer-events: auto; -webkit-appearance: none; background: white; border: 3px solid var(--color-primary); box-shadow: 0 2px 6px rgba(0,0,0,0.1); cursor: pointer; }
    .range-input-container input::-moz-range-thumb { height: 20px; width: 20px; border-radius: 50%; pointer-events: auto; background: white; border: 3px solid var(--color-primary); box-shadow: 0 2px 6px rgba(0,0,0,0.1); cursor: pointer; }
</style>

<section class="section">
    <div class="container">
        <div style="display: grid; grid-template-columns: 280px 1fr; gap: 40px;">
            
            <!-- Filters Sidebar -->
            <aside>
                <div class="detail-card" style="position: sticky; top: 100px;">
                    <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 25px; color: var(--color-primary);">Search Filters</h3>
                    
                    <form action="rooms.php" method="GET">
                        <!-- District Filter -->
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label style="display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--color-text-muted); margin-bottom: 8px;">District</label>
                            <select name="district" class="form-control" style="width: 100%; padding: 10px; border-radius: 8px; background: var(--color-surface-2); border: 1.5px solid var(--color-divider);">
                                <option value="">All Districts</option>
                                <option value="Toul Kork" <?php echo $district == 'Toul Kork' ? 'selected' : ''; ?>>Toul Kork</option>
                                <option value="Chamkarmon" <?php echo $district == 'Chamkarmon' ? 'selected' : ''; ?>>Chamkarmon</option>
                                <option value="Daun Penh" <?php echo $district == 'Daun Penh' ? 'selected' : ''; ?>>Daun Penh</option>
                                <option value="Sen Sok" <?php echo $district == 'Sen Sok' ? 'selected' : ''; ?>>Sen Sok</option>
                            </select>
                        </div>

                        <!-- Room Type Filter -->
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label style="display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--color-text-muted); margin-bottom: 8px;">Room Type</label>
                            <select name="type" class="form-control" style="width: 100%; padding: 10px; border-radius: 8px; background: var(--color-surface-2); border: 1.5px solid var(--color-divider);">
                                <option value="">All Types</option>
                                <option value="single" <?php echo $type == 'single' ? 'selected' : ''; ?>>Single Room</option>
                                <option value="studio" <?php echo $type == 'studio' ? 'selected' : ''; ?>>Studio</option>
                                <option value="apartment" <?php echo $type == 'apartment' ? 'selected' : ''; ?>>Apartment</option>
                            </select>
                        </div>

                        <!-- Price Range Filter -->
                        <div class="price-range-container">
                            <label style="display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--color-text-muted); margin-bottom: 15px;">Price Range (USD)</label>
                            
                            <div class="price-inputs">
                                <div class="price-field">
                                    <span>Min</span>
                                    <input type="number" name="min_price" id="min-price-input" value="<?php echo $min_price; ?>">
                                </div>
                                <div style="color: var(--color-text-faint);">—</div>
                                <div class="price-field">
                                    <span>Max</span>
                                    <input type="number" name="max_price" id="max-price-input" value="<?php echo $max_price; ?>">
                                </div>
                            </div>

                            <div class="range-slider">
                                <div class="range-fill" id="slider-fill"></div>
                                <div class="range-input-container">
                                    <input type="range" id="min-range" min="0" max="500" value="<?php echo $min_price; ?>" step="5">
                                    <input type="range" id="max-range" min="0" max="500" value="<?php echo $max_price; ?>" step="5">
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; border-radius: 10px; padding: 12px;">Apply Filters</button>
                        <a href="rooms.php" style="display: block; text-align: center; margin-top: 15px; font-size: 12px; color: var(--color-text-muted); text-decoration: none;">Reset All</a>
                    </form>
                </div>
            </aside>

            <!-- Results -->
            <div>
                <div class="section-header" style="margin-bottom: 40px;">
                    <div>
                        <p class="section-label">Results</p>
                        <h2 class="section-title"><?php echo count($rooms); ?> Rooms Available</h2>
                    </div>
                </div>

                <div class="rooms-grid">
                    <?php if (count($rooms) > 0): ?>
                        <?php foreach ($rooms as $room): ?>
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

                                    <?php $is_saved = in_array($room['id'], $saved_room_ids); ?>
                                    <button class="room-save <?php echo $is_saved ? 'saved' : ''; ?>" onclick="toggleFavorite(<?php echo $room['id']; ?>, this)">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="<?php echo $is_saved ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                                    </button>
                                </div>
                                <div class="room-card-body">
                                    <h3 class="room-card-title"><?php echo htmlspecialchars($room['title']); ?></h3>
                                    <p class="room-card-location">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                        <?php echo htmlspecialchars($room['district']); ?>
                                    </p>
                                    <div style="display: flex; align-items: center; justify-content: space-between; margin-top: auto; width: 100%; gap: 10px;">
                                        <div style="display: flex; gap: 12px; color: var(--color-text-muted); font-size: 13px; font-weight: 500;">
                                            <span style="display: flex; align-items: center; gap: 4px;">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="#F59E0B" stroke="#F59E0B" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                                <?php echo number_format($room['avg_rating'], 1); ?>
                                                <span style="color: var(--color-text-faint); margin-left: 2px;">(<?php echo $room['review_count']; ?> Review<?php echo $room['review_count'] == 1 ? '' : 's'; ?>)</span>
                                            </span>
                                        </div>
                                        <a href="room-detail.php?id=<?php echo $room['id']; ?>" class="btn btn-primary" style="flex: 1; padding: 10px; font-size: 13px; border-radius: 12px; justify-content: center;">View Details</a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="detail-card" style="grid-column: 1/-1; padding: 80px; text-align: center; background: var(--color-surface-2); border-style: dashed;">
                            <h4 style="font-size: 20px; font-weight: 700; color: var(--color-text);">No matches found</h4>
                            <p style="color: var(--color-text-muted); margin-top: 10px;">Try adjusting your filters or checking a different district.</p>
                            <a href="rooms.php" class="btn btn-primary" style="margin-top: 30px; border-radius: 10px;">Clear All Filters</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</section>

<script>
    const minRange = document.getElementById('min-range');
    const maxRange = document.getElementById('max-range');
    const minInput = document.getElementById('min-price-input');
    const maxInput = document.getElementById('max-price-input');
    const fill = document.getElementById('slider-fill');

    function updateSlider() {
        let minVal = parseInt(minRange.value);
        let maxVal = parseInt(maxRange.value);
        
        if (minVal > maxVal) {
            let temp = minVal;
            minVal = maxVal;
            maxVal = temp;
            minRange.value = minVal;
            maxRange.value = maxVal;
        }

        minInput.value = minVal;
        maxInput.value = maxVal;
        
        const minPercent = (minVal / minRange.max) * 100;
        const maxPercent = (maxVal / maxRange.max) * 100;
        
        fill.style.left = minPercent + "%";
        fill.style.width = (maxPercent - minPercent) + "%";
    }

    minRange.addEventListener('input', updateSlider);
    maxRange.addEventListener('input', updateSlider);
    minInput.addEventListener('input', () => { minRange.value = minInput.value; updateSlider(); });
    maxInput.addEventListener('input', () => { maxRange.value = maxInput.value; updateSlider(); });
    
    // Initial call
    updateSlider();
</script>

<?php include 'includes/footer.php'; ?>
