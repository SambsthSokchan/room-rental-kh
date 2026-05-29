<?php
$modal_html = <<<HTML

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
                                src="<?php echo !empty(\$user['profile_image']) ? \$base_url . \$user['profile_image'] : ''; ?>"
                                style="width: 100%; height: 100%; object-fit: cover; <?php echo empty(\$user['profile_image']) ? 'display:none;' : ''; ?>">
                            <svg id="avatar-placeholder" width="24" height="24" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2"
                                style="<?php echo !empty(\$user['profile_image']) ? 'display:none;' : ''; ?>">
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
                            value="<?php echo htmlspecialchars(ucwords(strtolower(\$user['first_name']))); ?>" required pattern="^[^0-9]+$" title="Numbers are not allowed">
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" class="form-control"
                            value="<?php echo htmlspecialchars(ucwords(strtolower(\$user['last_name']))); ?>" required pattern="^[^0-9]+$" title="Numbers are not allowed">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control"
                        value="<?php echo htmlspecialchars(\$user['phone']); ?>">
                </div>

                <div class="form-group" style="margin-bottom: 15px;">
                    <label>University</label>
                    <input type="text" name="university" class="form-control"
                        value="<?php echo htmlspecialchars(\$user['university']); ?>">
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

HTML;

function patch_file($path, $modal) {
    $content = file_get_contents($path);
    if (strpos($content, 'modal-edit-profile') === false) {
        $content = str_replace("<?php include '../includes/footer.php'; ?>", $modal . "\n<?php include '../includes/footer.php'; ?>", $content);
        file_put_contents($path, $content);
        echo "Patched $path\n";
    }
}

patch_file('landlord/profile.php', $modal_html);
patch_file('admin/profile.php', $modal_html);
?>
