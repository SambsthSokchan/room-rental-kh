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

// Fetch Pending Landlord Requests
$stmt_lr = $pdo->query("SELECT * FROM users WHERE landlord_request = 'pending' ORDER BY created_at DESC");
$pending_landlord_requests = $stmt_lr->fetchAll();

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
            <a href="profile.php" class="btn btn-outline">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                My Profile
            </a>
        </div>

        <!-- Admin Stats -->
        <div class="dashboard-stats-grid">
            <div class="stat-card" style="--card-color: var(--color-primary);">
                <div class="stat-card-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <div class="stat-card-info">
                    <div class="stat-card-value"><?php echo number_format($total_students); ?></div>
                    <div class="stat-card-label">Total Students</div>
                </div>
            </div>

            <div class="stat-card" style="--card-color: var(--color-secondary);">
                <div class="stat-card-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                </div>
                <div class="stat-card-info">
                    <div class="stat-card-value"><?php echo number_format($total_landlords); ?></div>
                    <div class="stat-card-label">Landlords</div>
                </div>
            </div>

            <div class="stat-card" style="--card-color: var(--color-success);">
                <div class="stat-card-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9,22 9,12 15,12 15,22"/></svg>
                </div>
                <div class="stat-card-info">
                    <div class="stat-card-value"><?php echo number_format($total_rooms); ?></div>
                    <div class="stat-card-label">Live Listings</div>
                </div>
            </div>

            <div class="stat-card" style="--card-color: var(--color-error);">
                <div class="stat-card-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                </div>
                <div class="stat-card-info">
                    <div class="stat-card-value"><?php echo number_format($pending_rooms); ?></div>
                    <div class="stat-card-label">Pending Approval</div>
                </div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1.2fr; gap: 40px; align-items: start;">
            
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

                <div style="background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 24px; padding: 0; overflow: hidden; box-shadow: var(--shadow-sm);">
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 14px; min-width: 500px;">
                            <thead>
                                <tr style="background: var(--color-surface-2); text-align: left; border-bottom: 1px solid var(--color-divider);">
                                    <th style="padding: 15px 20px; color: var(--color-text-muted); font-weight: 600; text-transform: uppercase; font-size: 11px; letter-spacing: 0.05em;">User Details</th>
                                    <th style="padding: 15px 20px; color: var(--color-text-muted); font-weight: 600; text-transform: uppercase; font-size: 11px; letter-spacing: 0.05em;">Account Role</th>
                                    <th style="padding: 15px 20px; color: var(--color-text-muted); font-weight: 600; text-transform: uppercase; font-size: 11px; letter-spacing: 0.05em;">Joined Date</th>
                                    <th style="padding: 15px 20px; color: var(--color-text-muted); font-weight: 600; text-transform: uppercase; font-size: 11px; letter-spacing: 0.05em; text-align: center;">Control</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users_list as $index => $u): ?>
                                    <tr class="user-row" style="border-bottom: 1px solid var(--color-divider); transition: background 0.2s; <?php echo $index >= 5 ? 'display: none;' : ''; ?>">
                                        <td style="padding: 15px 20px;">
                                            <div style="display: flex; align-items: center; gap: 12px;">
                                                <div style="width: 36px; height: 36px; background: var(--color-primary-highlight); color: var(--color-primary); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; flex-shrink: 0;">
                                                    <?php echo strtoupper(substr($u['first_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <div style="font-weight: 600; color: var(--color-text);"><?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name']); ?></div>
                                                    <div style="font-size: 12px; color: var(--color-text-muted);"><?php echo htmlspecialchars($u['email']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td style="padding: 15px 20px;">
                                            <span class="badge <?php echo $u['role'] === 'admin' ? 'badge-primary' : ($u['role'] === 'landlord' ? 'badge-secondary' : 'badge-highlight'); ?>" style="padding: 4px 10px; font-size: 10px; border-radius: 8px; font-weight: 700; background: var(--color-surface-2);">
                                                <?php echo ucfirst($u['role']); ?>
                                            </span>
                                        </td>
                                        <td style="padding: 15px 20px; color: var(--color-text-muted); font-size: 13px;">
                                            <?php echo date("M d, Y", strtotime($u['created_at'])); ?>
                                        </td>
                                        <td style="padding: 15px 20px;">
                                            <div style="display: flex; gap: 8px; justify-content: center;">
                                                <button class="btn btn-outline" style="padding: 6px; color: var(--color-primary); border-color: transparent; border-radius: 8px;" 
                                                        onclick='openEditUserModal(<?php echo json_encode($u); ?>)'>
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                </button>
                                                <form action="process-user.php" method="POST" onsubmit="return confirm('Delete this user? This cannot be undone.');">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <button type="submit" class="btn btn-outline" style="padding: 6px; color: var(--color-error); border-color: transparent; border-radius: 8px;">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18m-2 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <?php if (count($users_list) > 5): ?>
                        <div style="padding: 15px; display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--color-divider);">
                            <button id="prev-page-btn" class="btn btn-outline" style="font-size: 13px; padding: 8px 20px; border-radius: 12px; transition: opacity 0.2s;" disabled>Previous</button>
                            <span id="page-info" style="font-size: 13px; color: var(--color-text-muted); font-weight: 600;">Page 1</span>
                            <button id="next-page-btn" class="btn btn-outline" style="font-size: 13px; padding: 8px 20px; border-radius: 12px; transition: opacity 0.2s;">Next</button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Pending Approvals -->
            <div style="display: flex; flex-direction: column; gap: 40px;">
                <div>
                    <h3 style="font-size: 20px; font-family: var(--font-body); font-weight: 700; margin-bottom: 25px;">Listing Reviews</h3>
                    
                    <?php if (count($pending_list) > 0): ?>
                        <div style="display: flex; flex-direction: column; gap: 20px;">
                            <?php foreach ($pending_list as $room): ?>
                                <div style="background: var(--color-surface); border-radius: 20px; border: 1px solid var(--color-border); box-shadow: var(--shadow-sm); padding: 25px; border-left: 4px solid var(--color-warning); display: flex; align-items: center; gap: 25px;">
                                    <div style="width: 140px; aspect-ratio: 1; border-radius: 16px; flex-shrink: 0; overflow: hidden; background: var(--color-surface-2);">
                                        <img src="<?php echo getImageUrl($room['cover_image'] ?? '', $base_url); ?>" alt="<?php echo htmlspecialchars($room['title']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                    </div>
                                    <div style="flex: 1;">
                                        <h4 style="font-size: 18px; font-family: var(--font-body); font-weight: 700; margin-bottom: 8px; color: var(--color-text);"><?php echo htmlspecialchars($room['title']); ?></h4>
                                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 15px;">
                                            <div style="width: 24px; height: 24px; background: var(--color-surface-2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700; color: var(--color-primary);">
                                                <?php echo strtoupper(substr($room['first_name'], 0, 1)); ?>
                                            </div>
                                            <p style="font-size: 13px; color: var(--color-text-muted);">
                                                By <span style="font-weight: 700; color: var(--color-text);"><?php echo htmlspecialchars($room['first_name'] . ' ' . $room['last_name']); ?></span>
                                            </p>
                                        </div>
                                        <div style="display: flex; gap: 12px;">
                                            <a href="../room-detail.php?id=<?php echo $room['id']; ?>" class="btn btn-outline" style="font-size: 13px; padding: 10px 20px; justify-content: center; border-radius: 12px;">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 6px;"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                Inspect
                                            </a>
                                            <form action="process-room.php" method="POST">
                                                <input type="hidden" name="room_id" value="<?php echo $room['room_id'] ?? $room['id']; ?>">
                                                <button type="submit" name="action" value="approve" class="btn btn-primary" style="font-size: 13px; padding: 10px 20px; border-radius: 12px; box-shadow: 0 4px 10px var(--color-primary-highlight);">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 6px;"><polyline points="20 6 9 17 4 12"/></svg>
                                                    Approve
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <span style="background: rgba(255, 152, 0, 0.1); color: var(--color-warning); font-weight: 700; padding: 8px 12px; border-radius: 10px; font-size: 11px;">PENDING</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="border-radius: 20px; padding: 40px; text-align: center; background: var(--color-surface-2); border: 2px dashed var(--color-border);">
                            <div style="width: 48px; height: 48px; background: var(--color-surface); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; color: var(--color-success);">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                            </div>
                            <p style="color: var(--color-text-muted); font-size: 14px; font-weight: 600;">All clear! No listings require review.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pending Landlord Requests -->
                <div>
                    <h3 style="font-size: 20px; font-family: var(--font-body); font-weight: 700; margin-bottom: 25px;">Landlord Requests</h3>
                    
                    <?php if (count($pending_landlord_requests) > 0): ?>
                        <div style="display: flex; flex-direction: column; gap: 20px;">
                            <?php foreach ($pending_landlord_requests as $req): ?>
                                <div style="background: var(--color-surface); border-radius: 20px; border: 1px solid var(--color-border); box-shadow: var(--shadow-sm); padding: 20px; border-left: 4px solid var(--color-primary); display: flex; align-items: center; gap: 20px;">
                                    <div style="width: 48px; height: 48px; background: var(--color-primary-highlight); color: var(--color-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 18px; flex-shrink: 0;">
                                        <?php echo strtoupper(substr($req['first_name'], 0, 1)); ?>
                                    </div>
                                    <div style="flex: 1;">
                                        <h4 style="font-size: 16px; font-weight: 700; color: var(--color-text); margin-bottom: 4px;">
                                            <?php echo htmlspecialchars($req['first_name'] . ' ' . $req['last_name']); ?>
                                        </h4>
                                        <p style="font-size: 13px; color: var(--color-text-muted);">
                                            <?php echo htmlspecialchars($req['email']); ?>
                                        </p>
                                    </div>
                                    <div style="display: flex; gap: 10px;">
                                        <form action="process-user.php" method="POST">
                                            <input type="hidden" name="user_id" value="<?php echo $req['id']; ?>">
                                            <button type="submit" name="action" value="approve_landlord" class="btn btn-primary" style="font-size: 12px; padding: 8px 15px; border-radius: 8px;">
                                                Approve
                                            </button>
                                        </form>
                                        <form action="process-user.php" method="POST">
                                            <input type="hidden" name="user_id" value="<?php echo $req['id']; ?>">
                                            <button type="submit" name="action" value="reject_landlord" class="btn btn-outline" style="font-size: 12px; padding: 8px 15px; border-radius: 8px; color: var(--color-error); border-color: var(--color-error);">
                                                Reject
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="border-radius: 20px; padding: 30px; text-align: center; background: var(--color-surface-2); border: 2px dashed var(--color-border);">
                            <p style="color: var(--color-text-muted); font-size: 14px; font-weight: 600;">No pending landlord requests.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Edit User Modal -->
<div class="modal-overlay" id="modal-edit-user" role="dialog" aria-labelledby="modal-edit-user-title">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modal-edit-user-title">Edit User Profile</h3>
      <button class="modal-close" onclick="closeModal('edit-user')" aria-label="Close">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
      </button>
    </div>
    <form action="process-user.php" method="POST">
        <input type="hidden" name="user_id" id="edit-user-id">
        <input type="hidden" name="action" value="update">
        <div class="modal-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label for="edit-u-first-name">First Name</label>
                    <input type="text" name="first_name" id="edit-u-first-name" required>
                </div>
                <div class="form-group">
                    <label for="edit-u-last-name">Last Name</label>
                    <input type="text" name="last_name" id="edit-u-last-name" required>
                </div>
            </div>
            <div class="form-group">
                <label for="edit-u-phone">Phone Number</label>
                <input type="tel" name="phone" id="edit-u-phone" placeholder="0xx xxx xxx">
            </div>
            <div class="form-group">
                <label for="edit-u-university">University/Organization</label>
                <input type="text" name="university" id="edit-u-university" placeholder="e.g. RUPP or Individual">
            </div>
            <div class="form-group">
                <label for="edit-u-role">Account Role</label>
                <select name="role" id="edit-u-role" required style="width: 100%; padding: 12px; border-radius: var(--radius-lg); border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text);">
                    <option value="student">Student</option>
                    <option value="landlord">Landlord</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
            <div class="form-group">
                <label for="edit-u-password">New Password (leave blank to keep current)</label>
                <input type="password" name="password" id="edit-u-password" placeholder="Enter new password">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeModal('edit-user')">Cancel</button>
            <button type="submit" class="btn btn-primary">Update User</button>
        </div>
    </form>
  </div>
</div>

<script>
function openEditUserModal(user) {
    document.getElementById('edit-user-id').value = user.id;
    document.getElementById('edit-u-first-name').value = user.first_name;
    document.getElementById('edit-u-last-name').value = user.last_name;
    document.getElementById('edit-u-phone').value = user.phone || '';
    document.getElementById('edit-u-university').value = user.university || '';
    document.getElementById('edit-u-role').value = user.role;
    document.getElementById('edit-u-password').value = '';
    
    openModal('edit-user');
}

document.addEventListener('DOMContentLoaded', function() {
    const itemsPerPage = 5;
    let currentPage = 1;
    const userRows = document.querySelectorAll('.user-row');
    const totalPages = Math.ceil(userRows.length / itemsPerPage);
    
    const prevBtn = document.getElementById('prev-page-btn');
    const nextBtn = document.getElementById('next-page-btn');
    const pageInfo = document.getElementById('page-info');
    
    function showPage(page) {
        const start = (page - 1) * itemsPerPage;
        const end = start + itemsPerPage;
        
        userRows.forEach((row, index) => {
            if (index >= start && index < end) {
                row.style.display = 'table-row';
            } else {
                row.style.display = 'none';
            }
        });
        
        if (pageInfo) {
            pageInfo.textContent = `Page ${page} of ${totalPages}`;
        }
        
        if (prevBtn) {
            prevBtn.disabled = page === 1;
            prevBtn.style.opacity = page === 1 ? '0.5' : '1';
            prevBtn.style.pointerEvents = page === 1 ? 'none' : 'auto';
        }
        
        if (nextBtn) {
            nextBtn.disabled = page === totalPages;
            nextBtn.style.opacity = page === totalPages ? '0.5' : '1';
            nextBtn.style.pointerEvents = page === totalPages ? 'none' : 'auto';
        }
    }
    
    if (prevBtn && nextBtn) {
        // Initialize first page
        showPage(currentPage);
        
        prevBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (currentPage > 1) {
                currentPage--;
                showPage(currentPage);
            }
        });
        
        nextBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (currentPage < totalPages) {
                currentPage++;
                showPage(currentPage);
            }
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>
