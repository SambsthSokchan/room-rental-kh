<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';
include '../includes/auth-check.php';

if ($_SESSION['role'] !== 'landlord') {
    header("Location: ../");
    exit();
}

include '../includes/header.php';
?>

<section class="section">
    <div class="container container--narrow">
        <div class="room-card" style="padding: 40px;">
            <div style="margin-bottom: 30px;">
                <h2 class="section-title">List a New Room</h2>
                <p class="section-subtitle">Provide details about your property to attract students.</p>
            </div>

            <form action="save-room.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" name="title" id="title" placeholder="e.g., Modern Studio near RUPP" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Monthly Rent (USD)</label>
                        <input type="number" name="price" id="price" placeholder="120" required>
                    </div>
                    <div class="form-group">
                        <label for="type">Room Type</label>
                        <select name="type" id="type" required>
                            <option value="single">Single Room</option>
                            <option value="double">Double Room</option>
                            <option value="studio">Studio</option>
                            <option value="apartment">Apartment</option>
                            <option value="shared">Shared Room</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="district">District</label>
                        <select name="district" id="district" required>
                            <option value="Toul Kork">Toul Kork</option>
                            <option value="Chamkarmon">Chamkarmon</option>
                            <option value="Daun Penh">Daun Penh</option>
                            <option value="Sen Sok">Sen Sok</option>
                            <option value="Meanchey">Meanchey</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="address">Specific Address / Landmark</label>
                        <input type="text" name="address" id="address" placeholder="St. 289, near TK Avenue" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Description & Amenities</label>
                    <textarea name="description" id="description" rows="5" placeholder="Include details like Wi-Fi, AC, Parking, Electricity price, etc."></textarea>
                </div>

                <div class="form-group">
                    <label for="images">Room Images (Select multiple)</label>
                    <div style="border: 2px dashed var(--color-border); padding: 30px; border-radius: var(--radius-lg); text-align: center; background: var(--color-surface-2); transition: all 0.3s ease;">
                        <input type="file" name="images[]" id="images" multiple accept="image/*" style="display: none;">
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('images').click()">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            Choose Images
                        </button>
                        <p id="file-count" style="margin-top: 15px; font-size: 13px; color: var(--color-text-muted);">No files selected</p>
                    </div>
                </div>

                <div style="display: flex; gap: 15px; margin-top: 40px;">
                    <button type="submit" class="btn btn-primary" style="flex: 2; justify-content: center;">Publish Listing</button>
                    <a href="dashboard.php" class="btn btn-outline" style="flex: 1; justify-content: center;">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</section>

<script>
document.getElementById('images').addEventListener('change', function(e) {
    const count = e.target.files.length;
    document.getElementById('file-count').textContent = count + (count === 1 ? ' file' : ' files') + ' selected';
});
</script>

<?php include '../includes/footer.php'; ?>
