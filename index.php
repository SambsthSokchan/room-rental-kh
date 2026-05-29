<?php
session_start();
require_once 'includes/db.php';
require_once 'class/Room.php';

$roomObj = new Room();

// Fetch top 6 rooms with images and ratings (for both logged in and logged out users)
$stmt = $pdo->query("
    SELECT r.*, 
           (SELECT COALESCE(AVG(rating), 5.0) FROM reviews WHERE room_id = r.id) as avg_rating,
           (SELECT COUNT(*) FROM reviews WHERE room_id = r.id) as review_count
    FROM rooms r 
    WHERE status = 'approved' 
    ORDER BY created_at DESC 
    LIMIT 6
");
$rooms = [];
while ($row = $stmt->fetch()) {
    $imgStmt = $pdo->prepare("SELECT image_path FROM room_images WHERE room_id = ? LIMIT 4");
    $imgStmt->execute([$row['id']]);
    $row['images'] = $imgStmt->fetchAll(PDO::FETCH_COLUMN);
    $rooms[] = $row;
}

// Get saved rooms for current student
$saved_room_ids = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT room_id FROM saved_rooms WHERE student_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $saved_room_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

$page_title = "Home - RoomKH";
$root = '';
include 'includes/header.php';
?>

<!-- HERO -->
<section class="hero">
  <div class="container">
    <div class="hero-inner">
      <div class="hero-text">
        <div class="hero-badge">
          <span></span>
          Students First · Phnom Penh
        </div>
        <h1>
          Find the perfect <em>room</em> for your university life.
        </h1>
        <p>
          Browse verified student rooms and apartments across Phnom Penh. Close to campus, affordable, and safe.
        </p>
        <div class="hero-cta">
          <a href="#rooms" class="btn btn-primary">Explore Rooms</a>
          <a href="#how-it-works" class="btn btn-outline">How it Works</a>
        </div>
        <div class="hero-stats">
          <div>
            <strong>1,200+</strong>
            <span>Verified Units</span>
          </div>
          <div>
            <strong>12</strong>
            <span>Districts</span>
          </div>
          <div>
            <strong>100%</strong>
            <span>Student Focus</span>
          </div>
        </div>
      </div>
      <div class="hero-image">
        <div class="hero-image-wrapper">
          <img src="assets/images/hero.png" alt="Modern student room">
        </div>
        <div class="hero-badge-glass">
           <div class="hero-badge-icon">
             <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 11l-3 3-2-2"/></svg>
           </div>
           <div class="hero-badge-text">
             <h4>Trusted by Students</h4>
             <p>Verified Landlords only</p>
           </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- SEARCH BAR -->
<section class="search-section" id="search">
  <div class="container">
    <form action="rooms.php" method="GET" class="search-bar">
      <div class="search-field">
        <label>District</label>
        <select name="district">
          <option value="">All Districts</option>
          <option value="Toul Kork">Toul Kork</option>
          <option value="Chamkarmon">Chamkarmon</option>
          <option value="Daun Penh">Daun Penh</option>
          <option value="Sen Sok">Sen Sok</option>
        </select>
      </div>
      <div class="search-field">
        <label>Price Range</label>
        <select name="max_price">
          <option value="">Any Price</option>
          <option value="100">Under $100</option>
          <option value="200">$100 - $200</option>
          <option value="400">$200 - $400</option>
        </select>
      </div>
      <div class="search-field">
        <label>Room Type</label>
        <select name="type">
          <option value="">All Types</option>
          <option value="single">Single Room</option>
          <option value="studio">Studio</option>
          <option value="apartment">Apartment</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
        Find Rooms
      </button>
    </form>
  </div>
</section>

<!-- ROOMS LISTING -->
<section class="section" id="rooms">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="section-label">Top Picks</p>
        <h2 class="section-title">Explore Featured Rooms</h2>
        <p class="section-subtitle">Verified listings with all standard amenities included.</p>
      </div>
      <a href="rooms.php" class="link-all">View All Listings</a>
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
        <div class="detail-card" style="grid-column: 1/-1; padding: 60px; text-align: center; background: var(--color-surface-2);">
            <p style="color: var(--color-text-muted);">No rooms found yet.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- BROWSE BY DISTRICT -->
<section class="section" id="areas" style="background: var(--color-surface-2);">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="section-label">Locations</p>
        <h2 class="section-title">Browse by District</h2>
      </div>
    </div>
    <div class="areas-grid">
      <a href="rooms.php?district=Toul Kork" class="area-card">
        <div class="area-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg></div>
        <div class="area-name">Toul Kork</div>
        <div class="area-count">Phnom Penh</div>
      </a>
      <a href="rooms.php?district=Chamkarmon" class="area-card">
        <div class="area-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
        <div class="area-name">Chamkarmon</div>
        <div class="area-count">Phnom Penh</div>
      </a>
      <a href="rooms.php?district=Sen Sok" class="area-card">
        <div class="area-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg></div>
        <div class="area-name">Sen Sok</div>
        <div class="area-count">Phnom Penh</div>
      </a>
      <a href="rooms.php?district=Daun Penh" class="area-card">
        <div class="area-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16"/><path d="M12 7v10M9 7v10M15 7v10"/></svg></div>
        <div class="area-name">Daun Penh</div>
        <div class="area-count">Phnom Penh</div>
      </a>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="section" id="how-it-works">
  <div class="container">
    <div class="section-header centered">
        <p class="section-label">Simplicity</p>
        <h2 class="section-title">How RoomKH Works</h2>
    </div>
    <div class="hiw-grid">
      <div class="hiw-step">
        <div class="hiw-number">1</div>
        <h3>Search & Save</h3>
        <p>Browse through hundreds of verified rooms near your campus and save your favorites for later.</p>
      </div>
      <div class="hiw-step">
        <div class="hiw-number">2</div>
        <h3>Connect Directly</h3>
        <p>Inquire about rooms instantly via our messaging system or contact the landlord via phone.</p>
      </div>
      <div class="hiw-step">
        <div class="hiw-number">3</div>
        <h3>Move In</h3>
        <p>Book a viewing, sign your agreement, and move into your new student home with confidence.</p>
      </div>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
