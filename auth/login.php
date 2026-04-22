<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['first_name'] = $user['first_name'];

        // Redirect to Profile (Central Hub)
        header("Location: ../" . $user['role'] . "/profile.php");
        exit();
    } else {
        $error = "Invalid email or password!";
    }
}

include '../includes/header.php';
?>

<section class="section">
    <div class="container container--narrow">
        <div class="room-card" style="padding: 40px;">
            <div style="text-align: center; margin-bottom: 30px;">
                <h1 style="font-size: 32px; margin-bottom: 10px;">Sign In</h1>
                <p style="color: var(--color-text-muted);">Access your RoomKH account</p>
            </div>

            <?php if ($error): ?>
                <div style="background: var(--color-primary-highlight); color: var(--color-error); padding: 12px; border-radius: var(--radius-md); margin-bottom: 20px; font-size: 14px; text-align: center; border: 1px solid var(--color-error);">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" name="email" id="email" placeholder="name@example.com" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px; justify-content: center;">Sign In</button>
            </form>

            <div style="text-align: center; margin-top: 24px; font-size: 14px; color: var(--color-text-muted);">
                Don't have an account? <a href="register.php" style="color: var(--color-primary); font-weight: 600;">Create one</a>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
