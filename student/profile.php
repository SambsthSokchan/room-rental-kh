<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';
include '../includes/auth-check.php';

if ($_SESSION['role'] !== 'student') {
    header("Location: ../");
    exit();
}

$student_id = $_SESSION['user_id'];

// Fetch saved rooms
$stmt = $pdo->prepare("SELECT r.*, (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as main_image FROM saved_rooms s JOIN rooms r ON s.room_id = r.id WHERE s.student_id = ? ORDER BY s.saved_at DESC");
$stmt->execute([$student_id]);
$saved_rooms = $stmt->fetchAll();

// Fetch student details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$student_id]);
$user = $stmt->fetch();

include '../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header" style="margin-bottom: 40px;">
            <div>
                <p class="section-label">Guest Profile</p>
                <h2 class="section-title" style="font-size: 42px; margin-bottom: 8px;">Hello, <?php echo htmlspecialchars($user['first_name']); ?></h2>
                <p class="section-subtitle">Manage your account details and view your favorite room listings.</p>
            </div>
            <button class="btn btn-outline" onclick="openModal('edit-profile')" style="margin-top: 20px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                Edit Account
            </button>
        </div>

        <!-- Identity Card (Landlord Style) -->
        <div class="room-card" style="padding: 40px; margin-bottom: 40px;">
            <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 40px; padding-bottom: 30px; border-bottom: 1px solid var(--color-surface-2);">
                <div style="width: 80px; height: 80px; background: var(--color-primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 700;">
                    <?php echo strtoupper(substr($user['first_name'] ?? 'U', 0, 1)); ?>
                </div>
                <div>
                    <h3 style="font-size: 24px; margin-bottom: 5px;"><?php echo htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?></h3>
                    <p style="color: var(--color-text-muted);"><?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
                    <span class="room-badge" style="display: inline-block; margin-top: 10px; background: var(--color-primary-highlight); color: var(--color-primary); border: 1px solid var(--color-primary);">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 5px;"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                        Student Account
                    </span>
                </div>
            </div>

            <div class="profile-details" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 30px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-text-muted); margin-bottom: 8px;">Phone Number</label>
                    <p style="font-size: 16px; font-weight: 500;"><?php echo htmlspecialchars($user['phone'] ?: 'Not provided'); ?></p>
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-text-muted); margin-bottom: 8px;">University</label>
                    <p style="font-size: 16px; font-weight: 500;"><?php echo htmlspecialchars($user['university'] ?: 'Not provided'); ?></p>
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-text-muted); margin-bottom: 8px;">Member Since</label>
                    <p style="font-size: 16px; font-weight: 500;"><?php echo $user['created_at'] ? date('M d, Y', strtotime($user['created_at'])) : 'Unknown'; ?></p>
                </div>
            </div>
        </div>

        <!-- Premium Stat Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 60px;">
            <div class="room-card" style="padding: 24px; border-left: 4px solid var(--color-primary); display: flex; align-items: center; gap: 20px; background: var(--color-surface);">
                <div style="width: 48px; height: 48px; background: var(--color-primary-highlight); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--color-primary);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                </div>
                <div>
                    <h3 style="font-size: 24px; font-family: var(--font-body); font-weight: 700; margin-bottom: 2px;"><?php echo count($saved_rooms); ?></h3>
                    <p style="font-size: 12px; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">Saved Rooms</p>
                </div>
            </div>
            
            <div class="room-card" style="padding: 24px; border-left: 4px solid var(--color-secondary); display: flex; align-items: center; gap: 20px; background: var(--color-surface);">
                <div style="width: 48px; height: 48px; background: color-mix(in oklab, var(--color-secondary) 15%, transparent); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--color-secondary);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </div>
                <div>
                    <h3 style="font-size: 24px; font-family: var(--font-body); font-weight: 700; margin-bottom: 2px;">0</h3>
                    <p style="font-size: 12px; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">Messages</p>
                </div>
            </div>

            <div class="room-card" style="padding: 24px; border-left: 4px solid var(--color-text-faint); display: flex; align-items: center; gap: 20px; background: var(--color-surface);">
                <div style="width: 48px; height: 48px; background: var(--color-surface-2); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--color-text-muted);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                </div>
                <div>
                    <h3 style="font-size: 20px; font-family: var(--font-body); font-weight: 700; margin-bottom: 2px; text-transform: uppercase;"><?php echo htmlspecialchars($user['university'] ?: 'Not Set'); ?></h3>
                    <p style="font-size: 12px; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">University</p>
                </div>
            </div>
        </div>

        <!-- Favorites Section -->
        <div class="section-header" style="margin-bottom: 30px;">
            <h3 style="font-size: 24px; font-family: var(--font-display); font-weight: 700; color: var(--color-text);">My Favorites</h3>
        </div>

        <div class="rooms-grid" style="margin-bottom: 60px;">
            <?php if (count($saved_rooms) > 0): ?>
                <?php foreach ($saved_rooms as $room): ?>
                    <article class="room-card">
                        <div class="room-card-image">
                            <?php 
                            $img_src = $room['main_image'] ?: '/assets/images/hero.png';
                            if (strpos($img_src, '/') === 0) { $img_src = $base_url . ltrim($img_src, '/'); }
                            ?>
                            <img src="<?php echo $img_src; ?>" alt="<?php echo htmlspecialchars($room['title']); ?>">
                            <button class="room-save saved" onclick="toggleFavorite(<?php echo $room['id']; ?>, this)">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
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
                                <a href="../room.php?id=<?php echo $room['id']; ?>" class="btn btn-primary" style="flex: 2; justify-content: center; padding: 10px;">View Details</a>
                                <button class="btn btn-outline" style="flex: 1; justify-content: center; padding: 10px;" onclick="openModal('contact')">Chat</button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="room-card" style="grid-column: 1/-1; padding: 80px 40px; text-align: center; background: var(--color-surface-2); border-style: dashed; border-width: 2px;">
                    <div style="width: 80px; height: 80px; background: var(--color-surface); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px; color: var(--color-text-faint); box-shadow: var(--shadow-sm);">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    </div>
                    <h4 style="font-size: 22px; font-family: var(--font-display); font-weight: 700; margin-bottom: 12px; color: var(--color-text);">No saved rooms yet</h4>
                    <p style="color: var(--color-text-muted); margin-bottom: 30px; font-size: 16px; max-width: 400px; margin-inline: auto;">Start exploring rooms across Phnom Penh and save the ones you like for quick access later.</p>
                    <a href="../rooms.php" class="btn btn-primary" style="padding: 12px 32px;">Start Exploring</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- App Preferences -->
        <div class="container container--narrow" style="margin-top: 80px;">
            <div class="room-card" style="padding: 40px;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 25px;">
                    <div style="width: 32px; height: 4px; background: var(--color-primary); border-radius: 2px;"></div>
                    <h4 style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--color-primary);">App Preferences</h4>
                </div>
                
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 24px; background: var(--color-surface-2); border-radius: var(--radius-xl); border: 1px solid var(--color-border);">
                    <div style="display: flex; align-items: center; gap: 20px;">
                        <div style="width: 48px; height: 48px; background: var(--color-surface); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--color-primary); box-shadow: var(--shadow-sm); border: 1px solid var(--color-border);">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        </div>
                        <div>
                            <p style="font-weight: 700; font-size: 16px; color: var(--color-text);">Interface Theme</p>
                            <p style="font-size: 13px; color: var(--color-text-muted);">Switch between light and dark modes.</p>
                        </div>
                    </div>
                    <button class="btn btn-outline" data-theme-toggle style="padding: 10px 20px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;"><path d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z"/></svg>
                        Change Theme
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
