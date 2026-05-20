<?php
session_start();
require_once '../includes/db.php';
require_once '../class/User.php';

$root = '../';
$page_title = "Register";
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userObj = new User();

    $data = [
        'first_name' => trim($_POST['first_name']),
        'last_name'  => trim($_POST['last_name']),
        'email'      => trim($_POST['email']),
        'password'   => $_POST['password'],
        'phone'      => trim($_POST['phone'] ?? ''),
        'university' => trim($_POST['university'] ?? ''),
        'role'       => 'student'
    ];

    if (empty($data['first_name']) || empty($data['email']) || empty($data['password'])) {
        $error = "Please fill in all required fields.";
    } elseif (preg_match('/\d/', $data['first_name']) || preg_match('/\d/', $data['last_name'])) {
        $error = "First and last name cannot contain numbers.";
    } elseif (strlen($data['password']) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($userObj->register($data)) {
        $success = "Account created! Please login.";
    } else {
        $error = "Email already exists! Please try logging in.";
    }
}

include '../includes/header.php';
?>

<section class="section">
    <div class="container container--narrow">
        <div class="auth-card">
            <h2>Create Account</h2>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div style="text-align: center; padding: 40px 20px;">
                    <div style="width: 64px; height: 64px; background: color-mix(in oklab, var(--color-success) 15%, transparent); color: var(--color-success); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    </div>
                    <h3 style="font-size: 24px; font-weight: 800; color: var(--color-text); margin-bottom: 10px;">Welcome to RoomKH!</h3>
                    <p style="color: var(--color-text-muted); margin-bottom: 30px; font-size: 15px;">Your account has been created successfully.</p>
                    <a href="login.php" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 14px; font-size: 16px;">
                        Sign In Now
                    </a>
                </div>
            <?php else: ?>
                <form method="POST" autocomplete="off">
                    <div class="form-row">
                        <div class="form-group">
                            <label>First Name *</label>
                            <input type="text" name="first_name" required placeholder="Sophea" pattern="^[^0-9]+$" title="Numbers are not allowed" value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" autocomplete="new-password">
                        </div>
                        <div class="form-group">
                            <label>Last Name *</label>
                            <input type="text" name="last_name" required placeholder="Chan" pattern="^[^0-9]+$" title="Numbers are not allowed" value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" autocomplete="new-password">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required placeholder="your@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" placeholder="0xx xxx xxx" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label>University</label>
                        <select name="university">
                            <option value="">Select University</option>
                            <option <?= (($_POST['university'] ?? '') === 'RUPP') ? 'selected' : '' ?>>RUPP</option>
                            <option <?= (($_POST['university'] ?? '') === 'ITC') ? 'selected' : '' ?>>ITC</option>
                            <option <?= (($_POST['university'] ?? '') === 'PPIT') ? 'selected' : '' ?>>PPIT</option>
                            <option <?= (($_POST['university'] ?? '') === 'Norton University') ? 'selected' : '' ?>>Norton University</option>
                            <option <?= (($_POST['university'] ?? '') === 'Other') ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="password" required placeholder="Min 6 characters">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%">
                        Create Account
                    </button>
                </form>
                <p style="margin-top:1rem;text-align:center">
                    Already have account? <a href="login.php" style="font-weight: 700; color: var(--color-primary);">Sign In</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
