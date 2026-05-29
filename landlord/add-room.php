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

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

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
                    <label>Pin Location on Map</label>
                    <div id="room-map" style="height: 300px; width: 100%; border-radius: var(--radius-lg); border: 2px solid var(--color-divider); z-index: 1;"></div>
                    <input type="hidden" name="latitude" id="latitude" value="11.5564">
                    <input type="hidden" name="longitude" id="longitude" value="104.9282">
                    <p style="font-size: 12px; color: var(--color-text-muted); margin-top: 8px;">Drag the marker or click on the map to set the exact location.</p>
                </div>

                <div class="form-group">
                    <label for="description">Description & Amenities</label>
                    <textarea name="description" id="description" rows="5" placeholder="Include details like Wi-Fi, AC, Parking, Electricity price, etc."></textarea>
                </div>

                <div class="form-group">
                    <label for="images">Room Images (Select 4 or more for best look)</label>
                    <div style="border: 2px dashed var(--color-border); padding: 30px; border-radius: var(--radius-lg); text-align: center; background: var(--color-surface-2); transition: all 0.3s ease;">
                        <input type="file" name="images[]" id="images" multiple accept="image/*" style="display: none;">
                        <div id="image-preview-container" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 15px; margin-bottom: 20px;"></div>
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('images').click()">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            Choose Images
                        </button>
                        <p id="file-count" style="margin-top: 15px; font-size: 13px; color: var(--color-text-muted);">Select at least 4 images for the premium gallery look</p>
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
// Map Manager
const map = L.map('room-map').setView([11.5564, 104.9282], 13);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

let marker = L.marker([11.5564, 104.9282], {draggable: true}).addTo(map);

function updateCoordinates(lat, lng) {
    document.getElementById('latitude').value = lat;
    document.getElementById('longitude').value = lng;
}

map.on('click', function(e) {
    marker.setLatLng(e.latlng);
    updateCoordinates(e.latlng.lat, e.latlng.lng);
});

marker.on('dragend', function(e) {
    const position = marker.getLatLng();
    updateCoordinates(position.lat, position.lng);
});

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
        fileCount.innerHTML = `<strong>${files.length}</strong> files selected. <span style="color: var(--color-success);">Ready to upload!</span>`;
    } else {
        fileCount.textContent = 'Select at least 4 images for the premium gallery look';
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
