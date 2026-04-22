<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';
include '../includes/auth-check.php';

// Ensure user is admin
if ($_SESSION['role'] !== 'admin') {
    header("Location: /");
    exit();
}

// Fetch Stats
$total_students  = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$total_landlords = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'landlord'")->fetchColumn();
$total_rooms     = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'approved'")->fetchColumn();
$pending_rooms   = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'pending'")->fetchColumn();

// Fetch Users with optional filtering
$role_filter = $_GET['role'] ?? '';
$user_query = "SELECT * FROM users";
$params = [];
if ($role_filter) {
    $user_query .= " WHERE role = ?";
    $params[] = $role_filter;
}
$user_query .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($user_query);
$stmt->execute($params);
$users_list = $stmt->fetchAll();

// Fetch Pending Rooms
$stmt = $pdo->query("SELECT r.*, u.first_name, u.last_name FROM rooms r JOIN users u ON r.landlord_id = u.id WHERE r.status = 'pending' ORDER BY r.created_at DESC");
$pending_list = $stmt->fetchAll();

include '../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <p class="section-label">System Administration</p>
                <h2 class="section-title">Control Panel</h2>
                <p class="section-subtitle">Manage listings, users, and platform integrity.</p>
            </div>
        </div>

        <!-- Admin Stats -->
        <div class="hero-stats" style="border: none; margin-bottom: 50px;">
            <div class="stat-item"><strong><?php echo $total_students; ?></strong><span>Students</span></div>
            <div class="stat-item"><strong><?php echo $total_landlords; ?></strong><span>Landlords</span></div>
            <div class="stat-item"><strong><?php echo $total_rooms; ?></strong><span>Live Listings</span></div>
            <div class="stat-item" style="color: var(--color-error);"><strong><?php echo $pending_rooms; ?></strong><span>To Approve</span></div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1.2fr; gap: 40px;">
            
            <!-- User Management -->
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <h3 style="font-size: 20px; font-family: var(--font-body); font-weight: 700;">User Management</h3>
                    <div style="display: flex; gap: 10px;">
                        <a href="dashboard.php" class="btn btn-outline" style="font-size: 11px; padding: 5px 10px; border-radius: 8px; <?php echo !$role_filter ? 'background: var(--color-primary-highlight);' : ''; ?>">All</a>
                        <a href="dashboard.php?role=landlord" class="btn btn-outline" style="font-size: 11px; padding: 5px 10px; border-radius: 8px; <?php echo $role_filter === 'landlord' ? 'background: var(--color-primary-highlight);' : ''; ?>">Landlords</a>
                        <a href="dashboard.php?role=student" class="btn btn-outline" style="font-size: 11px; padding: 5px 10px; border-radius: 8px; <?php echo $role_filter === 'student' ? 'background: var(--color-primary-highlight);' : ''; ?>">Students</a>
                    </div>
                </div>

                <div class="room-card" style="padding: 0; overflow: hidden;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                        <thead>
                            <tr style="background: var(--color-surface-2); text-align: left;">
                                <th style="padding: 15px;">Name / Email</th>
                                <th style="padding: 15px;">Role</th>
                                <th style="padding: 15px;">Joined</th>
                                <th style="padding: 15px; text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users_list as $u): ?>
                                <tr style="border-bottom: 1px solid var(--color-divider);">
                                    <td style="padding: 15px;">
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name']); ?></div>
                                        <div style="font-size: 12px; color: var(--color-text-muted);"><?php echo htmlspecialchars($u['email']); ?></div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <span class="room-badge" style="background: <?php echo $u['role'] === 'admin' ? 'var(--color-primary)' : ($u['role'] === 'landlord' ? 'var(--color-secondary)' : 'var(--color-primary-highlight)'); ?>; color: <?php echo $u['role'] === 'admin' ? 'var(--color-bg)' : 'inherit'; ?>;">
                                            <?php echo ucfirst($u['role']); ?>
                                        </span>
                                    </td>
                                    <td style="padding: 15px; color: var(--color-text-muted);">
                                        <?php echo date("M d, Y", strtotime($u['created_at'])); ?>
                                    </td>
                                    <td style="padding: 15px;">
                                        <div style="display: flex; gap: 8px; justify-content: center;">
                                            <form action="process-user.php" method="POST" onsubmit="return confirm('Delete this user? This cannot be undone.');">
                                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <button type="submit" class="btn btn-outline" style="padding: 5px; color: var(--color-error); border-color: transparent;">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18m-2 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pending Approvals -->
            <div>
                <h3 style="font-size: 20px; font-family: var(--font-body); font-weight: 700; margin-bottom: 25px;">Listing Reviews</h3>
                
                <?php if (count($pending_list) > 0): ?>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <?php foreach ($pending_list as $room): ?>
                            <div class="room-card" style="padding: 20px;">
                                <div style="margin-bottom: 15px;">
                                    <h4 style="font-size: 15px; margin-bottom: 3px;"><?php echo htmlspecialchars($room['title']); ?></h4>
                                    <p style="font-size: 12px; color: var(--color-text-muted);">
                                        By <span style="font-weight: 600;"><?php echo htmlspecialchars($room['first_name'] . ' ' . $room['last_name']); ?></span>
                                    </p>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                    <a href="../room.php?id=<?php echo $room['id']; ?>" class="btn btn-outline" style="font-size: 12px; padding: 8px; justify-content: center;">Review</a>
                                    <form action="process-room.php" method="POST" style="flex: 1;">
                                        <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                                        <button type="submit" name="action" value="approve" class="btn btn-primary" style="width: 100%; font-size: 12px; padding: 8px; background: var(--color-success); border: none;">Approve</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="room-card" style="padding: 30px; text-align: center; background: var(--color-surface-2);">
                        <p style="color: var(--color-text-muted); font-size: 13px;">✅ No rooms to review.</p>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
