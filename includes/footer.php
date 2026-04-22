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
    <form action="<?php echo $base_url; ?>auth/process-profile-update.php" method="POST">
        <div class="modal-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label for="edit-first-name">First Name</label>
                    <input type="text" name="first_name" id="edit-first-name" value="<?php echo htmlspecialchars($_SESSION['first_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="edit-last-name">Last Name</label>
                    <input type="text" name="last_name" id="edit-last-name" value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" required>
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

<!-- Scripts -->
<script src="<?php echo $base_url; ?>assets/js/main.js?v=<?php echo time(); ?>"></script>
</body>
</html>
