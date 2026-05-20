<?php
session_start();
require_once '../includes/db.php';
require_once '../class/User.php';

$root = '../';
$page_title = "Login";
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userObj = new User();
    $user = $userObj->login($_POST['email'], $_POST['password']);

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name']    = $user['first_name'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['profile_image'] = $user['profile_image'];

        // Redirect by role
        if ($user['role'] === 'admin')
            header("Location: ../admin/dashboard.php");
        elseif ($user['role'] === 'landlord')
            header("Location: ../landlord/dashboard.php");
        else
            header("Location: ../student/dashboard.php");
        exit();
    } else {
        $error = "Invalid email or password!";
    }
}

include '../includes/header.php';
?>

<section class="section">
    <div class="container container--narrow">
        <div class="auth-card">
            <h2>Sign In to RoomKH</h2>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required placeholder="your@email.com">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Your password">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%">
                    Sign In
                </button>
            </form>
            <p style="margin-top:1rem;text-align:center">
                No account? <a href="register.php">Register here</a>
            </p>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
