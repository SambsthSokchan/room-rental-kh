<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'includes/db.php';

// Build the search query
$conditions = [];
$params = [];

if (!empty($_GET['district'])) {
    $conditions[] = "district = ?";
    $params[] = $_GET['district'];
}

if (!empty($_GET['type'])) {
    $conditions[] = "type = ?";
    $params[] = $_GET['type'];
}

if (!empty($_GET['max_price'])) {
    $conditions[] = "price <= ?";
    $params[] = (int)$_GET['max_price'];
}

$query = "SELECT r.*, (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as main_image FROM rooms r WHERE status = 'approved'";
if (!empty($conditions)) {
    $query .= " AND " . implode(" AND ", $conditions);
}
$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

// Get saved rooms for current user
$saved_room_ids = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT room_id FROM saved_rooms WHERE student_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $saved_room_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

include 'includes/header.php';
?>

<section class="section">
    <div class="container">
        <div style="display: grid; grid-template-columns: 280px 1fr; gap: 40px;">
            
            <!-- Filters Sidebar -->
            <aside>
                <div class="room-card" style="padding: 25px; position: sticky; top: 100px;">
                    <h3 style="font-size: 18px; font-family: var(--font-body); font-weight: 700; margin-bottom: 20px;">Filters</h3>
                    
                    <form action="rooms.php" method="GET">
                        <div class="form-group">
                            <label>District</label>
                            <select name="district" class="form-control">
                                <option value="">All Districts</option>
                                <option value="Toul Kork" <?php echo isset($_GET['district']) && $_GET['district'] == 'Toul Kork' ? 'selected' : ''; ?>>Toul Kork</option>
                                <option value="Chamkarmon" <?php echo isset($_GET['district']) && $_GET['district'] == 'Chamkarmon' ? 'selected' : ''; ?>>Chamkarmon</option>
                                <option value="Daun Penh" <?php echo isset($_GET['district']) && $_GET['district'] == 'Daun Penh' ? 'selected' : ''; ?>>Daun Penh</option>
                                <option value="Sen Sok" <?php echo isset($_GET['district']) && $_GET['district'] == 'Sen Sok' ? 'selected' : ''; ?>>Sen Sok</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Room Type</label>
                            <select name="type" class="form-control">
                                <option value="">All Types</option>
                                <option value="single" <?php echo isset($_GET['type']) && $_GET['type'] == 'single' ? 'selected' : ''; ?>>Single Room</option>
                                <option value="studio" <?php echo isset($_GET['type']) && $_GET['type'] == 'studio' ? 'selected' : ''; ?>>Studio</option>
                                <option value="apartment" <?php echo isset($_GET['type']) && $_GET['type'] == 'apartment' ? 'selected' : ''; ?>>Apartment</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Max Price (USD)</label>
                            <input type="number" name="max_price" class="form-control" placeholder="Any" value="<?php echo isset($_GET['max_price']) ? $_GET['max_price'] : ''; ?>">
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; margin-top: 10px;">Apply Filters</button>
                        <a href="rooms.php" style="display: block; text-align: center; margin-top: 15px; font-size: 13px; color: var(--color-text-muted);">Reset All</a>
                    </form>
                </div>
            </aside>

            <!-- Results -->
            <div>
                <div class="section-header" style="margin-bottom: 30px;">
                    <div>
                        <h2 class="section-title"><?php echo count($rooms); ?> Rooms Found</h2>
                        <p class="section-subtitle">Showing the best matches for your search in Phnom Penh.</p>
                    </div>
                </div>

                <div class="rooms-grid">
                    <?php if (count($rooms) > 0): ?>
                        <?php foreach ($rooms as $room): ?>
                            <article class="room-card">
                                <div class="room-card-image">
                                    <?php 
                                    $img_src = $room['main_image'] ?: '/assets/images/hero.png';
                                    if (strpos($img_src, '/') === 0) { $img_src = $base_url . ltrim($img_src, '/'); }
                                    else if (!str_starts_with($img_src, 'http')) { $img_src = $base_url . $img_src; }
                                    ?>
                                    <img src="<?php echo $img_src; ?>" alt="<?php echo htmlspecialchars($room['title']); ?>">
                                    <span class="room-badge" style="background: var(--color-surface); color: var(--color-text);"><?php echo ucfirst($room['type']); ?></span>
                                    <?php $is_saved = in_array($room['id'], $saved_room_ids); ?>
                                    <button class="room-save <?php echo $is_saved ? 'saved' : ''; ?>" 
                                            onclick="toggleFavorite(<?php echo $room['id']; ?>, this)"
                                            aria-label="<?php echo $is_saved ? 'Remove from saved' : 'Save room'; ?>">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="<?php echo $is_saved ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="2">
                                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                                        </svg>
                                    </button>
                                </div>
                                <div class="room-card-body">
                                    <div class="room-price">$<?php echo number_format($room['price'], 0); ?> <span class="room-price-unit">/ mo</span></div>
                                    <div class="room-title"><?php echo htmlspecialchars($room['title']); ?></div>
                                    <div class="room-location">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                        <?php echo htmlspecialchars($room['district']); ?>
                                    </div>
                                    
                                    <div style="display: flex; gap: 10px; margin-top: 20px;">
                                        <a href="room.php?id=<?php echo $room['id']; ?>" class="btn btn-primary" style="flex: 1; justify-content: center; padding: 10px;">Details</a>
                                        <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $room['landlord_id']): ?>
                                            <a href="landlord/edit-room.php?id=<?php echo $room['id']; ?>" class="btn btn-outline" style="flex: 1; justify-content: center; padding: 10px; font-size: 14px;">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 5px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                Edit
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="room-card" style="grid-column: 1/-1; padding: 80px; text-align: center; background: var(--color-surface-2);">
                            <h4 style="font-size: 20px; font-weight: 700;">No matches found</h4>
                            <p style="color: var(--color-text-muted); margin-top: 10px;">Try adjusting your filters or checking a different district.</p>
                            <a href="rooms.php" class="btn btn-outline" style="margin-top: 30px;">Clear All Filters</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
