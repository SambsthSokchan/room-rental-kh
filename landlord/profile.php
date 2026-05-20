<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';
include '../includes/auth-check.php';

if ($_SESSION['role'] !== 'landlord') {
    header("Location: ../");
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

include '../includes/header.php';
?>

<section class="section">
    <div class="container container--narrow">
        <div class="section-header">
            <div>
                <p class="section-label">Account Settings</p>
                <h2 class="section-title">Your Profile</h2>
                <p class="section-subtitle">Manage your personal information and account security.</p>
            </div>
        </div>

        <div class="room-card" style="padding: 40px; margin-top: 30px;">
            <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 40px; padding-bottom: 30px; border-bottom: 1px solid var(--color-surface-2);">
                <div style="width: 80px; height: 80px; background: var(--color-text); color: var(--color-bg); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 700; overflow: hidden;">
                    <?php if (!empty($user['profile_image'])): ?>
                        <img src="<?php echo $base_url . $user['profile_image']; ?>" alt="Profile" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <div>
                    <h3 style="font-size: 24px; margin-bottom: 5px;"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h3>
                    <p style="color: var(--color-text-muted);"><?php echo htmlspecialchars($user['email']); ?></p>
                    <span class="badge badge-secondary" style="margin-top: 10px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 5px;"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                        Professional Landlord
                    </span>
                </div>
            </div>

            <div class="profile-details" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 30px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-text-muted); margin-bottom: 8px;">Phone Number</label>
                    <p style="font-size: 16px; font-weight: 500;"><?php echo htmlspecialchars($user['phone'] ?: 'Not provided'); ?></p>
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-text-muted); margin-bottom: 8px;">University/Organization</label>
                    <p style="font-size: 16px; font-weight: 500;"><?php echo htmlspecialchars($user['university'] ?: 'Not provided'); ?></p>
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-text-muted); margin-bottom: 8px;">Member Since</label>
                    <p style="font-size: 16px; font-weight: 500;"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></p>
                </div>
            </div>

            <div style="margin-top: 50px; padding-top: 30px; border-top: 1px solid var(--color-surface-2);">
                <h4 style="font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-text-muted); margin-bottom: 20px;">App Preferences</h4>
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 15px 20px; background: var(--color-surface-2); border-radius: var(--radius-lg);">
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="width: 40px; height: 40px; background: var(--color-surface); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--color-primary); box-shadow: var(--shadow-sm);">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        </div>
                        <div>
                            <p style="font-weight: 600; font-size: 15px;">Dark Mode</p>
                            <p style="font-size: 12px; color: var(--color-text-muted);">Switch between light and dark interface themes.</p>
                        </div>
                    </div>
                    <button class="btn btn-outline" data-theme-toggle>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        Toggle Theme
                    </button>
                </div>
            </div>

            <div style="margin-top: 50px; display: flex; gap: 15px;">
                <button class="btn btn-outline" onclick="openModal('edit-profile')" style="border-radius: var(--radius-lg); flex: 1; justify-content: center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    Edit Profile
                </button>
                <a href="dashboard.php" class="btn btn-primary" style="background: var(--color-text); border-color: var(--color-text); border-radius: var(--radius-lg); flex: 1; justify-content: center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                    Landlord Dashboard
                </a>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
