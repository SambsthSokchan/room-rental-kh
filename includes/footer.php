</main>

<footer id="about">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <div class="nav-logo" style="margin-bottom:0">
          <svg width="28" height="28" viewBox="0 0 32 32" fill="none" aria-label="RoomKH">
            <rect width="32" height="32" rx="8" fill="var(--color-primary)"/>
            <path d="M6 22V13l10-7 10 7v9" stroke="var(--color-bg)" stroke-width="2" stroke-linecap="round"/>
            <rect x="12" y="16" width="8" height="6" rx="1" fill="var(--color-bg)"/>
          </svg>
          RoomKH
        </div>
        <p>Helping university students in Phnom Penh find safe, affordable, and convenient housing since 2024.</p>
      </div>
      <div class="footer-col">
        <h4>Browse</h4>
        <ul>
          <li><a href="<?php echo $base_url; ?>#rooms">All Listings</a></li>
          <li><a href="<?php echo $base_url; ?>?type=studio#rooms">Studio Rooms</a></li>
          <li><a href="<?php echo $base_url; ?>?type=shared#rooms">Shared Houses</a></li>
          <li><a href="<?php echo $base_url; ?>#rooms">Furnished Rooms</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>For Landlords</h4>
        <ul>
          <li><a href="<?php echo $base_url; ?>auth/register.php?role=landlord">List a Room</a></li>
          <li><a href="#">Pricing Plans</a></li>
          <li><a href="<?php echo $base_url; ?>landlord/dashboard.php">Manage Listings</a></li>
          <li><a href="#">Guidelines</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Support</h4>
        <ul>
          <li><a href="#">Help Center</a></li>
          <li><a href="#">Contact Us</a></li>
          <li><a href="#">Privacy Policy</a></li>
          <li><a href="#">Terms of Use</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>© <?php echo date("Y"); ?> RoomKH — Find Room for Rent in Phnom Penh</p>
      <p>Made with ❤️ for Cambodian university students</p>
    </div>
  </div>
</footer>

<!-- TOAST CONTAINER -->
<div class="toast-container" id="toast-container" aria-live="polite"></div>

<!-- MODALS -->
<div class="modal-overlay" id="modal-login" role="dialog" aria-labelledby="modal-login-title">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modal-login-title">Sign In to RoomKH</h3>
      <button class="modal-close" onclick="closeModal('login')" aria-label="Close">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
      </button>
    </div>
    <form action="<?php echo $base_url; ?>auth/login.php" method="POST">
        <div class="modal-body">
            <div class="form-group">
                <label for="login-email">Email Address</label>
                <input type="email" name="email" id="login-email" placeholder="your@email.com" required>
            </div>
            <div class="form-group">
                <label for="login-password">Password</label>
                <input type="password" name="password" id="login-password" placeholder="Enter password" required>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeModal('login')">Cancel</button>
            <button type="submit" class="btn btn-primary">Sign In</button>
        </div>
    </form>
  </div>
</div>

<div class="modal-overlay" id="modal-contact" role="dialog" aria-labelledby="modal-contact-title">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modal-contact-title">Contact Landlord</h3>
      <button class="modal-close" onclick="closeModal('contact')" aria-label="Close">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label for="contact-name">Your Name</label>
        <input type="text" id="contact-name" placeholder="Sophea Chan">
      </div>
      <div class="form-group">
        <label for="contact-phone">Phone Number</label>
        <input type="tel" id="contact-phone" placeholder="0xx xxx xxx">
      </div>
      <div class="form-group">
        <label for="contact-message">Message</label>
        <textarea id="contact-message" rows="4" placeholder="I'm interested in this room. When can I arrange a visit?"></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('contact')">Cancel</button>
      <button class="btn btn-primary" onclick="window.showToast('✅ Message sent! The landlord will contact you soon.', 'success'); closeModal('contact');">Send Message</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="modal-edit-profile" role="dialog" aria-labelledby="modal-edit-title">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modal-edit-title">Edit Your Profile</h3>
      <button class="modal-close" onclick="closeModal('edit-profile')" aria-label="Close">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
      </button>
    </div>
    <form action="<?php echo $base_url; ?>auth/process-profile-update.php" method="POST" enctype="multipart/form-data">
        <div class="modal-body">
            <div class="form-group" style="text-align: center; margin-bottom: 20px;">
                <div style="position: relative; width: 100px; height: 100px; margin: 0 auto;">
                    <div id="profile-preview" style="width: 100px; height: 100px; border-radius: 50%; background: var(--color-surface-2); display: flex; align-items: center; justify-content: center; overflow: hidden; border: 2px solid var(--color-primary);">
                        <?php if (!empty($_SESSION['profile_image'])): ?>
                            <img src="<?php echo $base_url . $_SESSION['profile_image']; ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <span style="font-size: 32px; font-weight: 700; color: var(--color-primary);"><?php echo strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)); ?></span>
                        <?php endif; ?>
                    </div>
                    <label for="edit-profile-image" style="position: absolute; bottom: 0; right: 0; background: var(--color-primary); color: white; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px solid white; box-shadow: var(--shadow-sm);">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    </label>
                    <input type="file" name="profile_image" id="edit-profile-image" hidden accept="image/*" onchange="previewProfileImage(this)">
                </div>
                <p style="font-size: 12px; color: var(--color-text-muted); margin-top: 8px;">Click icon to upload new photo</p>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label for="edit-first-name">First Name</label>
                    <input type="text" name="first_name" id="edit-first-name" value="<?php echo htmlspecialchars($_SESSION['first_name'] ?? ''); ?>" required pattern="^[^0-9]+$" title="Numbers are not allowed">
                </div>
                <div class="form-group">
                    <label for="edit-last-name">Last Name</label>
                    <input type="text" name="last_name" id="edit-last-name" value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" required pattern="^[^0-9]+$" title="Numbers are not allowed">
                </div>
            </div>
            <div class="form-group">
                <label for="edit-phone">Phone Number</label>
                <input type="tel" name="phone" id="edit-phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="0xx xxx xxx">
            </div>
            <div class="form-group">
                <label for="edit-university">University/Organization</label>
                <input type="text" name="university" id="edit-university" value="<?php echo htmlspecialchars($user['university'] ?? ''); ?>" placeholder="e.g. RUPP or Individual">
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
function previewProfileImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('profile-preview');
            preview.innerHTML = `<img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover;">`;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<!-- Scripts -->
<script src="<?php echo $base_url; ?>assets/js/main.js?v=<?php echo time(); ?>"></script>
</body>
</html>
