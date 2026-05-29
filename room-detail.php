<?php
session_start();
require_once 'includes/db.php';
require_once 'class/Room.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$roomObj = new Room();

$ignore_status = false;
if (isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'landlord')) {
    $ignore_status = true;
}

$room = $roomObj->getRoomById($id, $ignore_status);

if (!$room) {
    die("Room not found!");
}

$images = $roomObj->getRoomImages($id);

// Fetch reviews
$stmtReviews = $pdo->prepare("SELECT r.*, u.first_name, u.last_name FROM reviews r JOIN users u ON r.student_id = u.id WHERE r.room_id = ? ORDER BY r.created_at DESC");
$stmtReviews->execute([$id]);
$reviews = $stmtReviews->fetchAll();

$total_reviews = count($reviews);
$avg_rating = 0;
if ($total_reviews > 0) {
    $sum = 0;
    foreach ($reviews as $rev) {
        $sum += $rev['rating'];
    }
    $avg_rating = round($sum / $total_reviews, 1);
} else {
    $avg_rating = 5.0; // Default if no reviews
}

$page_title = $room['title'];
$root = '';
include 'includes/header.php';

?>

<section class="section">
    <div class="container">
        <a href="index.php" class="back-link">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Back to All Rooms
        </a>

        <div class="room-detail-grid">
            <!-- LEFT COLUMN: IMAGES & DESCRIPTION -->
            <div class="room-images">
                <?php if (!empty($images)): ?>
                    <?php $main_img_url = getImageUrl($images[0]['image_path'], $base_url); ?>
                    <div class="room-main-image-container">
                        <img src="<?= $main_img_url ?>" id="main-room-image" class="room-images-main" alt="<?= htmlspecialchars($room['title']) ?>">
                    </div>
                    
                    <?php if (!empty($images)): ?>
                        <div class="room-thumbnails">
                            <?php foreach ($images as $index => $img): ?>
                                <?php $thumb_url = getImageUrl($img['image_path'], $base_url); ?>
                                <div class="thumb-item <?= $index === 0 ? 'active' : '' ?>" onclick="swapMainImage('<?= $thumb_url ?>', this)">
                                    <img src="<?= $thumb_url ?>" alt="Room Thumbnail">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <script>
                    function swapMainImage(src, thumb) {
                        document.getElementById('main-room-image').src = src;
                        document.querySelectorAll('.thumb-item').forEach(el => el.classList.remove('active'));
                        thumb.classList.add('active');
                    }
                    </script>
                <?php else: ?>
                    <div style="aspect-ratio: 16/9; background: var(--color-surface-2); border-radius: var(--radius-xl); display: flex; align-items: center; justify-content: center; color: var(--color-text-muted); font-size: 18px;">
                        🏠 No Image Provided
                    </div>
                <?php endif; ?>

                <div class="room-info-box">
                    <h3>Description</h3>
                    <p style="line-height: 1.8; color: var(--color-text-muted);">
                        <?= nl2br(htmlspecialchars($room['description'])) ?>
                    </p>
                </div>

                <!-- REVIEWS SECTION -->
                <div class="room-info-box" style="margin-top: 25px;" id="reviews">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                        <div>
                            <h3 style="margin-bottom: 5px;">Student Reviews</h3>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="display: flex; align-items: center; gap: 4px; color: #F59E0B;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                    <span style="font-size: 16px; font-weight: 700; color: var(--color-text);"><?= number_format($avg_rating, 1) ?></span>
                                </div>
                                <span style="color: var(--color-text-muted); font-size: 14px;">(<?= $total_reviews ?> verified review<?= $total_reviews == 1 ? '' : 's' ?>)</span>
                            </div>
                        </div>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <?php if ($_SESSION['role'] === 'student'): ?>
                                <button type="button" onclick="openReviewModal()" class="btn btn-outline" style="border-radius: 12px; padding: 10px 15px; font-size: 13px;">Write a Review</button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="<?= $base_url ?>auth/login.php" class="btn btn-outline" style="border-radius: 12px; padding: 10px 15px; font-size: 13px; text-decoration: none;">Log in to Review</a>
                        <?php endif; ?>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <?php if (empty($reviews)): ?>
                            <div style="text-align: center; color: var(--color-text-muted); font-size: 14px; padding: 20px 0;">
                                No reviews yet. Be the first to review!
                            </div>
                        <?php else: ?>
                            <?php foreach ($reviews as $rev): ?>
                                <div style="padding-bottom: 20px; border-bottom: 1px solid var(--color-divider);">
                                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 10px;">
                                        <div style="width: 40px; height: 40px; background: var(--color-primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700;">
                                            <?= strtoupper(substr($rev['first_name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <h5 style="font-size: 14px; margin-bottom: 2px;"><?= htmlspecialchars($rev['first_name'] . ' ' . substr($rev['last_name'], 0, 1) . '.') ?></h5>
                                            <span style="font-size: 11px; color: var(--color-text-faint);"><?= date('M j, Y', strtotime($rev['created_at'])) ?></span>
                                        </div>
                                        <div style="margin-left: auto; display: flex; gap: 2px; color: #F59E0B;">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php if ($i <= $rev['rating']): ?>
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" stroke="none"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                                <?php else: ?>
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <p style="font-size: 14px; line-height: 1.6; color: var(--color-text-muted);">
                                        <?= nl2br(htmlspecialchars($rev['comment'])) ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if ($total_reviews > 3): // Logic for load more can be added later ?>
                                <button class="btn btn-outline" style="width: 100%; justify-content: center; border-radius: 12px; margin-top: 10px;">Load All <?= $total_reviews ?> Review<?= $total_reviews == 1 ? '' : 's' ?></button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: INFO & CONTACT -->
            <div class="room-info">
                <div class="room-header">
                    <span class="badge badge-success" style="margin-bottom: 15px;"><?= htmlspecialchars($room['type']) ?></span>
                    <h1 class="section-title" style="margin-bottom: 15px; font-size: 36px;"><?= htmlspecialchars($room['title']) ?></h1>
                    <div class="room-price-large">$<?= number_format($room['price'], 0) ?><span>/month</span></div>
                </div>

                <div class="room-info-box">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                        <h3 style="font-size: 20px;">Property Details</h3>
                        <span style="font-size: 10px; font-weight: 800; background: var(--color-surface-2); padding: 4px 10px; border-radius: 6px; color: var(--color-text-muted); border: 1px solid var(--color-border);">ID: #<?= str_pad($room['id'], 4, '0', STR_PAD_LEFT) ?></span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);">
                        <div class="info-item">
                            <div class="info-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            </div>
                            <div class="info-content">
                                <h4>District</h4>
                                <p><?= htmlspecialchars($room['district']) ?></p>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9,22 9,12 15,12 15,22"/></svg>
                            </div>
                            <div class="info-content">
                                <h4>Address</h4>
                                <p><?= htmlspecialchars($room['address']) ?></p>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 25px; border-radius: 12px; overflow: hidden; height: 250px; background: var(--color-surface-2); border: 1px solid var(--color-divider);">
                        <?php 
                        if (!empty($room['latitude']) && !empty($room['longitude'])) {
                            $map_query = $room['latitude'] . ',' . $room['longitude'];
                        } else {
                            $map_query = ($room['address'] ?? '') . ' ' . $room['district'] . ' Phnom Penh';
                        }
                        ?>
                        <iframe src="https://maps.google.com/maps?q=<?= urlencode($map_query) ?>&t=&z=15&ie=UTF8&iwloc=&output=embed" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
                    </div>

                    <div style="margin-top: 30px; padding-top: 25px; border-top: 1px solid var(--color-divider);">
                        <h4 style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--color-text-faint); margin-bottom: 20px;">Standard Amenities</h4>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div style="display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; color: var(--color-text);">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                High-speed WiFi
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; color: var(--color-text);">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                24/7 Security
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; color: var(--color-text);">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                Clean Water
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; color: var(--color-text);">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                Stable Power
                            </div>
                        </div>
                    </div>
                </div>

                <div class="landlord-contact">
                    <div class="landlord-header">
                        <div class="landlord-avatar">
                            <?= strtoupper(substr($room['first_name'], 0, 1)) ?>
                        </div>
                        <div class="landlord-meta">
                            <h4><?= htmlspecialchars($room['first_name'] . ' ' . $room['last_name']) ?></h4>
                            <p>Verified Professional Landlord</p>
                        </div>
                    </div>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="tel:<?= $room['phone'] ?>" class="contact-button" style="text-decoration: none; margin-bottom: 12px;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            Call Landlord: <?= htmlspecialchars($room['phone']) ?>
                        </a>
                        
                        <button onclick="openMessageModal(<?= $room['id'] ?>, <?= $room['landlord_id'] ?>, '<?= htmlspecialchars($room['title'], ENT_QUOTES) ?>')" class="btn btn-outline" style="width: 100%; justify-content: center; border-radius: var(--radius-lg); padding: var(--space-4);">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            Send Message
                        </button>

                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <div style="margin-top: 30px; padding-top: 25px; border-top: 2px dashed var(--color-border);">
                                <p style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--color-error); margin-bottom: 15px; letter-spacing: 0.1em;">Admin Controls</p>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                    <?php if ($room['status'] === 'pending'): ?>
                                        <form action="admin/process-room.php" method="POST">
                                            <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                                            <button type="submit" name="action" value="approve" class="btn btn-primary" style="width: 100%; background: var(--color-success); border: none;">Approve</button>
                                        </form>
                                    <?php endif; ?>
                                    <form action="admin/process-room.php" method="POST" onsubmit="return confirm('Delete this room permanently?');">
                                        <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                                        <button type="submit" name="action" value="delete" class="btn btn-outline" style="width: 100%; color: var(--color-error); border-color: var(--color-error);">Delete</button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 15px; background: var(--color-surface-2); border-radius: var(--radius-lg);">
                            <p style="font-size: 13px; color: var(--color-text-muted); margin-bottom: 15px;">Want to contact the landlord?</p>
                            <a href="auth/login.php" class="btn btn-primary" style="width: 100%; justify-content: center;">Sign In to Inquire</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Review Modal -->
<div class="modal-overlay" id="modal-review" role="dialog" aria-modal="true">
    <div class="modal" style="max-width: 500px;">
        <div class="modal-header">
            <h3>Write a Review</h3>
            <button class="modal-close" onclick="closeReviewModal()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="reviewForm" onsubmit="submitReview(event)">
            <div class="modal-body">
                <input type="hidden" name="room_id" value="<?= $room['id'] ?>">
                
                <div class="form-group">
                    <label>Rating (1-5)</label>
                    <div style="display: flex; gap: 10px; margin-top: 10px; margin-bottom: 20px;" id="star-rating">
                        <?php for($i=1; $i<=5; $i++): ?>
                            <svg data-rating="<?= $i ?>" onclick="setRating(<?= $i ?>)" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#F59E0B" stroke-width="2" style="cursor: pointer;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="rating" id="ratingValue" value="0" required>
                </div>

                <div class="form-group">
                    <label>Your Comment</label>
                    <textarea name="comment" class="form-control" rows="4" required placeholder="Tell us about your experience..." style="resize: vertical;"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeReviewModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit Review</button>
            </div>
        </form>
    </div>
</div>

<script>
let currentRating = 0;

function openReviewModal() {
    document.getElementById('modal-review').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeReviewModal() {
    document.getElementById('modal-review').classList.remove('open');
    document.body.style.overflow = '';
}

function setRating(rating) {
    currentRating = rating;
    document.getElementById('ratingValue').value = rating;
    const stars = document.querySelectorAll('#star-rating svg');
    stars.forEach((star, index) => {
        if (index < rating) {
            star.setAttribute('fill', '#F59E0B');
        } else {
            star.setAttribute('fill', 'none');
        }
    });
}

function submitReview(event) {
    event.preventDefault();
    
    if (currentRating === 0) {
        alert('Please select a star rating.');
        return;
    }
    
    const formData = new FormData(document.getElementById('reviewForm'));
    fetch(window.baseUrl + 'student/process-review.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            window.location.reload();
        } else {
            alert(data.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert('An error occurred while submitting the review.');
    });
}
</script>

<?php include 'includes/footer.php'; ?>
