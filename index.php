<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'includes/db.php';

// Fetch featured rooms from database
$query = "SELECT r.*, (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as main_image FROM rooms r LIMIT 6";
$stmt = $pdo->prepare($query);
$stmt->execute();
$rooms = $stmt->fetchAll();

// Get saved rooms for current student
$saved_room_ids = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT room_id FROM saved_rooms WHERE student_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $saved_room_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

include 'includes/header.php';
?>

<!-- HERO -->
<section class="hero">
  <div class="container">
    <div class="hero-inner">
      <div class="hero-text">
        <div class="hero-badge">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>
          Phnom Penh · Students First
        </div>
        <h1>Find your perfect <em>room</em> near your university</h1>
        <p>Affordable rooms & apartments for students studying in Phnom Penh. Verified listings near RUPP, ITC, PPIT, and more.</p>
        <div class="hero-cta">
          <a href="#search" class="btn btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            Search Rooms
          </a>
          <a href="#how-it-works" class="btn btn-outline">How It Works</a>
        </div>
        <div class="hero-stats">
          <div class="stat-item"><strong>1,240+</strong><span>Verified Rooms</span></div>
          <div class="stat-item"><strong>12</strong><span>Districts</span></div>
          <div class="stat-item"><strong>$50+</strong><span>Starting Price</span></div>
        </div>
      </div>
      <div class="hero-image">
        <img src="assets/images/hero.png" alt="Modern student room in Phnom Penh" width="700" height="525" loading="eager">
        <div class="hero-image-overlay">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--color-primary)" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9,22 9,12 15,12 15,22"/></svg>
          <div>
            <div class="price">$120/mo</div>
            <div class="label">Featured Listing · Toul Kork</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- SEARCH BAR -->
<section class="search-section" id="search">
  <div class="container">
    <div class="search-bar">
      <div class="search-field">
        <label for="search-district">District</label>
        <select id="search-district">
          <option value="">All Districts</option>
          <option value="Toul Kork">Toul Kork (ទួលគោក)</option>
          <option value="Chamkarmon">Chamkarmon (ចំការម៉ន)</option>
          <option value="Daun Penh">Daun Penh (ដូនពេញ)</option>
          <option value="Sen Sok">Sen Sok (សែនសុខ)</option>
        </select>
      </div>
      <div class="search-field">
        <label for="search-price">Max Price (USD/month)</label>
        <select id="search-price">
          <option value="">Any Price</option>
          <option>Under $100</option>
          <option>$100 – $200</option>
          <option>$200 – $400</option>
          <option>$400+</option>
        </select>
      </div>
      <div class="search-field">
        <label for="search-type">Room Type</label>
        <select id="search-type">
          <option value="">All Types</option>
          <option value="single">Single Room</option>
          <option value="studio">Studio</option>
          <option value="apartment">Apartment</option>
        </select>
      </div>
      <button class="btn btn-primary" onclick="window.location.href='<?php echo $base_url; ?>rooms.php?district=' + document.getElementById('search-district').value + '&type=' + document.getElementById('search-type').value + '&max_price=' + document.getElementById('search-price').value" style="height:48px;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
        Search
      </button>
    </div>
  </div>
</section>

<!-- ROOMS LISTING -->
<section class="section" id="rooms">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="section-label">Available Now</p>
        <h2 class="section-title">Featured Rooms & Apartments</h2>
        <p class="section-subtitle">Hand-picked premium listings for students in Phnom Penh</p>
      </div>
      <a href="#" class="link-all">View all listings <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg></a>
    </div>

    <div class="rooms-grid">
      <?php if (count($rooms) > 0): ?>
        <?php foreach ($rooms as $room): ?>
          <article class="room-card">
            <div class="room-card-image">
              <img src="<?php echo $room['main_image'] ? $base_url . ltrim($room['main_image'], '/') : $base_url . 'assets/images/hero.png'; ?>" alt="<?php echo htmlspecialchars($room['title']); ?>" loading="lazy">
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
              <div class="room-price">$<?php echo number_format($room['price'], 0); ?> <span class="room-price-unit">/ month</span></div>
              <div class="room-title"><?php echo htmlspecialchars($room['title']); ?></div>
              <div class="room-location">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <?php echo htmlspecialchars($room['district'] . ', ' . $room['address']); ?>
              </div>
              <div style="display: flex; gap: 10px; margin-top: 20px;">
                <a href="room.php?id=<?php echo $room['id']; ?>" class="btn btn-primary" style="flex: 1; justify-content: center; padding: 8px; font-size: 14px;">Details</a>
                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $room['landlord_id']): ?>
                  <a href="landlord/edit-room.php?id=<?php echo $room['id']; ?>" class="btn btn-outline" style="flex: 1; justify-content: center; padding: 8px; font-size: 14px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 5px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    Edit
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      <?php else: ?>
        <p style="grid-column: 1/-1; text-align: center; padding: 40px; color: var(--color-text-muted);">No rooms found in the database. <a href="<?php echo $base_url; ?>auth/register.php?role=landlord" style="color: var(--color-primary);">List the first one!</a></p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- BROWSE BY DISTRICT -->
<section class="section" id="areas" style="background: var(--color-surface-2);">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="section-label">By Location</p>
        <h2 class="section-title">Browse by District</h2>
        <p class="section-subtitle">Find rooms near your university campus</p>
      </div>
    </div>
    <div class="areas-grid">
      <div class="area-card">
        <div class="area-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg></div>
        <div class="area-name">Toul Kork</div>
        <div class="area-count">ទួលគោក</div>
      </div>
      <div class="area-card">
        <div class="area-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
        <div class="area-name">Chamkarmon</div>
        <div class="area-count">ចំការម៉ន</div>
      </div>
      <div class="area-card">
        <div class="area-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg></div>
        <div class="area-name">Daun Penh</div>
        <div class="area-count">ដូនពេញ</div>
      </div>
      <div class="area-card">
        <div class="area-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg></div>
        <div class="area-name">Sen Sok</div>
        <div class="area-count">សែនសុខ</div>
      </div>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="section hiw-section" id="how-it-works">
  <div class="container">
    <div class="section-header">
      <div>
        <p class="section-label">Simple Steps</p>
        <h2 class="section-title">How It Works</h2>
        <p class="section-subtitle">Find and book your room in 3 easy steps</p>
      </div>
    </div>
    <div class="hiw-grid">
      <div class="hiw-step">
        <div class="hiw-number">1</div>
        <h3>Search & Filter</h3>
        <p>Search by district, price range, room type, and university proximity.</p>
      </div>
      <div class="hiw-step">
        <div class="hiw-number">2</div>
        <h3>Contact Owner</h3>
        <p>Message landlords directly through the platform or visit in person.</p>
      </div>
      <div class="hiw-step">
        <div class="hiw-number">3</div>
        <h3>Move In!</h3>
        <p>Sign the rental agreement and move into your new student home.</p>
      </div>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
