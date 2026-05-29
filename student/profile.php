<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../includes/db.php';
include '../includes/auth-check.php';

if ($_SESSION['role'] !== 'student') {
    header("Location: ../");
    exit();
}

$student_id = $_SESSION['user_id'];

// Fetch user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$student_id]);
$user = $stmt->fetch();

// Stats
$stmt_saved = $pdo->prepare("SELECT COUNT(*) FROM saved_rooms WHERE student_id = ?");
$stmt_saved->execute([$student_id]);
$saved_count = $stmt_saved->fetchColumn();

$stmt_msg = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE sender_id = ?");
$stmt_msg->execute([$student_id]);
$msg_count = $stmt_msg->fetchColumn();

include '../includes/header.php';
?>

<style>
    .perfect-profile-header {
        background: linear-gradient(135deg, var(--color-primary-highlight) 0%, var(--color-bg) 100%);
        padding: 60px 0;
        border-bottom: 1px solid var(--color-divider);
        margin-bottom: 50px;
        position: relative;
        overflow: hidden;
    }

    .perfect-profile-header::after {
        content: '';
        position: absolute;
        top: -50px;
        right: -50px;
        width: 300px;
        height: 300px;
        background: var(--color-primary);
        opacity: 0.05;
        border-radius: 50%;
    }

    .profile-card-main {
        display: flex;
        align-items: center;
        gap: 40px;
        position: relative;
        z-index: 2;
    }

    .large-avatar-wrapper {
        position: relative;
        width: 140px;
        height: 140px;
    }

    .large-avatar {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid white;
        box-shadow: var(--shadow-lg);
        background: var(--color-primary);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 48px;
        font-weight: 800;
    }

    .avatar-edit-btn {
        position: absolute;
        bottom: 5px;
        right: 5px;
        width: 36px;
        height: 36px;
        background: var(--color-primary);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 3px solid var(--color-bg);
        cursor: pointer;
        transition: transform 0.2s;
    }

    .avatar-edit-btn:hover {
        transform: scale(1.1);
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 30px;
        margin-bottom: 50px;
    }

    .info-item {
        background: white;
        padding: 20px 25px;
        border-radius: 24px;
        border: 1.5px solid var(--color-divider);
        display: flex;
        align-items: center;
        gap: 20px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .info-item:hover {
        border-color: var(--color-primary);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
    }

    .info-icon {
        width: 48px;
        height: 48px;
        background: var(--color-surface-2);
        color: var(--color-primary);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .info-content p:first-child {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--color-text-faint);
        margin-bottom: 2px;
    }

    .info-content p:last-child {
        font-size: 16px;
        font-weight: 700;
        color: var(--color-text);
    }
</style>

<div class="perfect-profile-header">
    <div class="container">
        <div class="profile-card-main">
            <div class="large-avatar-wrapper">
                <div class="large-avatar">
                    <?php if (!empty($user['profile_image'])): ?>
                        <img src="<?php echo $base_url . $user['profile_image']; ?>" alt="Profile"
                            style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                    <?php else: ?>
                        <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <button class="avatar-edit-btn" onclick="openModal('edit-profile')" title="Change Photo">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2.5">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z" />
                        <circle cx="12" cy="13" r="4" />
                    </svg>
                </button>
            </div>

            <div style="flex: 1;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 10px;">
                    <span style="display: inline-flex; align-items: center; justify-content: center; background: var(--color-primary); color: white; padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; box-shadow: 0 4px 12px rgba(0, 102, 51, 0.2);">Student</span>
                    <span
                        style="font-size: 13px; color: var(--color-success); font-weight: 700; display: flex; align-items: center; gap: 4px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="3">
                            <polyline points="20 6 9 17 4 12" />
                        </svg>
                        Verified Profile
                    </span>
                </div>
                <h1
                    style="font-size: 48px; font-family: var(--font-display); font-weight: 800; color: var(--color-text); line-height: 1.1; margin-bottom: 15px;">
                    <?php echo htmlspecialchars(ucwords(strtolower($user['first_name'] . ' ' . $user['last_name']))); ?>
                </h1>
                <div style="display: flex; gap: 30px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span
                            style="font-size: 24px; font-weight: 800; color: var(--color-primary);"><?php echo $saved_count; ?></span>
                        <span
                            style="font-size: 13px; color: var(--color-text-muted); font-weight: 600; text-transform: uppercase;">Saved <?php echo $saved_count == 1 ? 'Room' : 'Rooms'; ?></span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span
                            style="font-size: 24px; font-weight: 800; color: var(--color-secondary);"><?php echo $msg_count; ?></span>
                        <span
                            style="font-size: 13px; color: var(--color-text-muted); font-weight: 600; text-transform: uppercase;"><?php echo $msg_count == 1 ? 'Inquiry' : 'Inquiries'; ?> Sent</span>
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 12px; align-items: center;">
                <button class="btn btn-primary" onclick="openModal('edit-profile')"
                    style="border-radius: 14px; padding: 12px 25px; justify-content: center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        style="margin-right: 8px;">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                        <path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                    </svg>
                    Edit Profile
                </button>
                
                <?php if ($user['landlord_request'] === 'none'): ?>
                    <form action="request-landlord.php" method="POST" style="margin: 0;">
                        <button type="submit" class="btn btn-outline" style="border-radius: 14px; padding: 12px 25px; justify-content: center; background: white;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                <polyline points="9 22 9 12 15 12 15 22"></polyline>
                            </svg>
                            Request Landlord Status
                        </button>
                    </form>
                <?php elseif ($user['landlord_request'] === 'pending'): ?>
                    <div style="text-align: center; background: rgba(255, 152, 0, 0.1); color: var(--color-warning); padding: 12px 25px; border-radius: 14px; font-size: 13px; font-weight: 700;">
                        Landlord Request Pending
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<section class="section" style="padding-top: 0;">
    <div class="container">
        <div class="info-grid">
            <div class="info-item">
                <div class="info-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2.2">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                        <polyline points="22,6 12,13 2,6" />
                    </svg>
                </div>
                <div class="info-content">
                    <p>Email Address</p>
                    <p><?php echo htmlspecialchars($user['email']); ?></p>
                </div>
            </div>

            <div class="info-item">
                <div class="info-icon" style="color: var(--color-secondary);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2.2">
                        <path
                            d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                    </svg>
                </div>
                <div class="info-content">
                    <p>Phone Number</p>
                    <p><?php echo htmlspecialchars($user['phone'] ?: 'Not Added'); ?></p>
                </div>
            </div>

            <div class="info-item">
                <div class="info-icon" style="color: #8b5cf6;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2.2">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                        <path d="M6 12v5c3 3 9 3 12 0v-5" />
                    </svg>
                </div>
                <div class="info-content">
                    <p>University</p>
                    <p><?php echo htmlspecialchars($user['university'] ?: 'General'); ?></p>
                </div>
            </div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <h2 style="font-size: 24px; font-weight: 800;">Recently Saved Rooms</h2>
            <a href="dashboard.php"
                style="color: var(--color-primary); font-weight: 700; font-size: 14px; text-decoration: none;">View All
                Favorites</a>
        </div>

        <?php
        // Fetch top 3 saved rooms for preview
        $stmt_favs = $pdo->prepare("SELECT r.*, 
                                   (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as cover_image,
                                   (SELECT COALESCE(AVG(rating), 5.0) FROM reviews WHERE room_id = r.id) as avg_rating,
                                   (SELECT COUNT(*) FROM reviews WHERE room_id = r.id) as review_count
                                   FROM saved_rooms s
                                   JOIN rooms r ON s.room_id = r.id
                                   WHERE s.student_id = ?
                                   ORDER BY s.saved_at DESC LIMIT 3");
        $stmt_favs->execute([$student_id]);
        $recent_favs = $stmt_favs->fetchAll();
        ?>

        <?php if (count($recent_favs) > 0): ?>
            <div class="rooms-grid">
                <?php foreach ($recent_favs as $room): ?>
                    <article class="room-card">
                        <div class="room-card-gallery">
                            <div class="gallery-main">
                                <img src="<?php echo getImageUrl($room['cover_image'] ?? '', $base_url); ?>"
                                    alt="<?php echo htmlspecialchars($room['title']); ?>">
                            </div>
                            <span class="room-badge"><?php echo ucfirst($room['type']); ?></span>
                            <div class="room-price-tag">$<?php echo number_format($room['price'], 0); ?></div>
                        </div>
                        <div class="room-card-body">
                            <h3 class="room-card-title" style="font-size: 16px;"><?php echo htmlspecialchars($room['title']); ?>
                            </h3>
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-top: auto; width: 100%; gap: 10px; padding-top: 15px;">
                                <div style="display: flex; gap: 12px; color: var(--color-text-muted); font-size: 13px; font-weight: 500;">
                                    <span style="display: flex; align-items: center; gap: 4px;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="#F59E0B" stroke="#F59E0B" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                        <?php echo number_format($room['avg_rating'], 1); ?>
                                        <span style="color: var(--color-text-faint); margin-left: 2px;">(<?php echo $room['review_count']; ?> Review<?php echo $room['review_count'] == 1 ? '' : 's'; ?>)</span>
                                    </span>
                                </div>
                                <a href="../room-detail.php?id=<?php echo $room['id']; ?>" class="btn btn-primary" style="flex: 1; padding: 8px 12px; font-size: 12px; border-radius: 8px; justify-content: center;">View Room</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div
                style="text-align: center; padding: 40px; background: var(--color-surface-2); border-radius: 20px; border: 2px dashed var(--color-divider);">
                <p style="color: var(--color-text-muted);">You haven't saved any rooms yet.</p>
                <a href="../rooms.php" class="btn btn-outline" style="margin-top: 15px;">Browse Rooms</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Edit Profile Modal -->
<div class="modal-overlay" id="modal-edit-profile" role="dialog">
    <div class="modal" style="max-width: 500px;">
        <div class="modal-header">
            <h3>Edit Your Profile</h3>
            <button class="modal-close" onclick="closeModal('edit-profile')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 6L6 18M6 6l12 12" />
                </svg>
            </button>
        </div>
        <form action="../auth/process-profile-update.php" method="POST" enctype="multipart/form-data">
            <div class="modal-body">
                <div class="form-group" style="text-align: center; margin-bottom: 30px;">
                    <label style="cursor: pointer;">
                        <div
                            style="width: 80px; height: 80px; background: var(--color-surface-2); border-radius: 50%; margin: 0 auto 10px; display: flex; align-items: center; justify-content: center; border: 2px dashed var(--color-divider); overflow: hidden;">
                            <img id="avatar-preview"
                                src="<?php echo !empty($user['profile_image']) ? $base_url . $user['profile_image'] : ''; ?>"
                                style="width: 100%; height: 100%; object-fit: cover; <?php echo empty($user['profile_image']) ? 'display:none;' : ''; ?>">
                            <svg id="avatar-placeholder" width="24" height="24" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2"
                                style="<?php echo !empty($user['profile_image']) ? 'display:none;' : ''; ?>">
                                <path
                                    d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z" />
                                <circle cx="12" cy="13" r="4" />
                            </svg>
                        </div>
                        <span style="font-size: 12px; color: var(--color-primary); font-weight: 700;">Change
                            Photo</span>
                        <input type="file" name="profile_image" id="profile-image-input" hidden accept="image/*">
                    </label>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="first_name" class="form-control"
                            value="<?php echo htmlspecialchars(ucwords(strtolower($user['first_name']))); ?>" required pattern="^[^0-9]+$" title="Numbers are not allowed">
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" class="form-control"
                            value="<?php echo htmlspecialchars(ucwords(strtolower($user['last_name']))); ?>" required pattern="^[^0-9]+$" title="Numbers are not allowed">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control"
                        value="<?php echo htmlspecialchars($user['phone']); ?>">
                </div>

                <div class="form-group" style="margin-bottom: 15px;">
                    <label>University</label>
                    <input type="text" name="university" class="form-control"
                        value="<?php echo htmlspecialchars($user['university']); ?>">
                </div>

                <hr style="border: none; border-top: 1px solid var(--color-divider); margin: 20px 0;">

                <div class="form-group">
                    <label>New Password (Leave blank to keep current)</label>
                    <input type="password" name="new_password" class="form-control" placeholder="••••••••">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('edit-profile')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('profile-image-input').addEventListener('change', function (e) {
        const reader = new FileReader();
        reader.onload = function (event) {
            document.getElementById('avatar-preview').src = event.target.result;
            document.getElementById('avatar-preview').style.display = 'block';
            document.getElementById('avatar-placeholder').style.display = 'none';
        }
        reader.readAsDataURL(e.target.files[0]);
    });
</script>

<?php include '../includes/footer.php'; ?>
