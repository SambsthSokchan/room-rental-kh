<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';
include '../includes/auth-check.php';

if ($_SESSION['role'] !== 'landlord') {
    header("Location: ../");
    exit();
}

$landlord_id = $_SESSION['user_id'];
$room_id = $_GET['id'] ?? null;

if (!$room_id) {
    header("Location: dashboard.php");
    exit();
}

// Fetch room details and verify ownership
$stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ? AND landlord_id = ?");
$stmt->execute([$room_id, $landlord_id]);
$room = $stmt->fetch();

if (!$room) {
    die("Room not found or you don't have permission to edit it.");
}
// Fetch existing images
$stmt = $pdo->prepare("SELECT * FROM room_images WHERE room_id = ?");
$stmt->execute([$room_id]);
$existing_images = $stmt->fetchAll();

include '../includes/header.php';
?>

<section class="section">
    <div class="container container--narrow">
        <div class="room-card" style="padding: 40px;">
            <div style="margin-bottom: 30px;">
                <h2 class="section-title">Edit Listing</h2>
                <p class="section-subtitle">Update your property details to keep them accurate.</p>
            </div>

            <form action="process-edit-room.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                
                <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" name="title" id="title" value="<?php echo htmlspecialchars($room['title']); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Monthly Rent (USD)</label>
                        <input type="number" name="price" id="price" value="<?php echo htmlspecialchars($room['price']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="type">Room Type</label>
                        <select name="type" id="type" required>
                            <option value="single" <?php echo $room['type'] === 'single' ? 'selected' : ''; ?>>Single Room</option>
                            <option value="double" <?php echo $room['type'] === 'double' ? 'selected' : ''; ?>>Double Room</option>
                            <option value="studio" <?php echo $room['type'] === 'studio' ? 'selected' : ''; ?>>Studio</option>
                            <option value="apartment" <?php echo $room['type'] === 'apartment' ? 'selected' : ''; ?>>Apartment</option>
                            <option value="shared" <?php echo $room['type'] === 'shared' ? 'selected' : ''; ?>>Shared Room</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="district">District</label>
                        <select name="district" id="district" required>
                            <option value="Toul Kork" <?php echo $room['district'] === 'Toul Kork' ? 'selected' : ''; ?>>Toul Kork</option>
                            <option value="Chamkarmon" <?php echo $room['district'] === 'Chamkarmon' ? 'selected' : ''; ?>>Chamkarmon</option>
                            <option value="Daun Penh" <?php echo $room['district'] === 'Daun Penh' ? 'selected' : ''; ?>>Daun Penh</option>
                            <option value="Sen Sok" <?php echo $room['district'] === 'Sen Sok' ? 'selected' : ''; ?>>Sen Sok</option>
                            <option value="Meanchey" <?php echo $room['district'] === 'Meanchey' ? 'selected' : ''; ?>>Meanchey</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="address">Specific Address / Landmark</label>
                        <input type="text" name="address" id="address" value="<?php echo htmlspecialchars($room['address']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Description & Amenities</label>
                    <textarea name="description" id="description" rows="5"><?php echo htmlspecialchars($room['description']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Current Images</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 15px; margin-bottom: 25px;">
                        <?php foreach ($existing_images as $img): ?>
                            <div style="width: 100%; aspect-ratio: 1; border-radius: 8px; overflow: hidden; border: 1px solid var(--color-border); position: relative;">
                                <img src="<?php echo getImageUrl($img['image_path'], $base_url); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <label for="images">Add More Images</label>
                    <div style="border: 2px dashed var(--color-border); padding: 30px; border-radius: var(--radius-lg); text-align: center; background: var(--color-surface-2); transition: all 0.3s ease;">
                        <input type="file" name="images[]" id="images" multiple accept="image/*" style="display: none;">
                        <div id="image-preview-container" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 15px; margin-bottom: 20px;"></div>
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('images').click()">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            Choose Images
                        </button>
                        <p id="file-count" style="margin-top: 15px; font-size: 13px; color: var(--color-text-muted);">New images will be added to your gallery</p>
                    </div>
                </div>

                <div style="display: flex; gap: 15px; margin-top: 40px;">
                    <button type="submit" class="btn btn-primary" style="flex: 2; justify-content: center;">Save Changes</button>
                    <a href="dashboard.php" class="btn btn-outline" style="flex: 1; justify-content: center;">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</section>

<script>
// Gallery Manager
let selectedFiles = new DataTransfer();
const imagesInput = document.getElementById('images');
const container = document.getElementById('image-preview-container');
const fileCount = document.getElementById('file-count');

imagesInput.addEventListener('change', function(e) {
    const newFiles = Array.from(e.target.files);
    
    newFiles.forEach(file => {
        // Validation: 2MB limit
        if (file.size > 2 * 1024 * 1024) {
            alert(`File "${file.name}" is too large (max 2MB).`);
            return;
        }
        
        // Add to our collection
        selectedFiles.items.add(file);
    });

    // Update the actual input files
    imagesInput.files = selectedFiles.files;
    renderPreviews();
});

function renderPreviews() {
    container.innerHTML = '';
    const files = Array.from(selectedFiles.files);
    
    if (files.length > 0) {
        fileCount.innerHTML = `<strong>${files.length}</strong> new files selected to upload.`;
    } else {
        fileCount.textContent = 'New images will be added to your gallery';
    }

    files.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = function(event) {
            const div = document.createElement('div');
            div.style.cssText = 'width: 100%; aspect-ratio: 1; border-radius: 8px; overflow: hidden; border: 2px solid var(--color-primary); position: relative;';
            div.innerHTML = `
                <img src="${event.target.result}" style="width: 100%; height: 100%; object-fit: cover;">
                <button type="button" onclick="removeFile(${index})" style="position: absolute; top: 5px; right: 5px; background: var(--color-error); color: white; border: none; border-radius: 50%; width: 20px; height: 20px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold; box-shadow: 0 2px 4px rgba(0,0,0,0.2);">×</button>
            `;
            container.appendChild(div);
        }
        reader.readAsDataURL(file);
    });
}

function removeFile(index) {
    const newTransfer = new DataTransfer();
    const files = Array.from(selectedFiles.files);
    
    files.forEach((file, i) => {
        if (i !== index) newTransfer.items.add(file);
    });
    
    selectedFiles = newTransfer;
    imagesInput.files = selectedFiles.files;
    renderPreviews();
}
</script>

<?php include '../includes/footer.php'; ?>
