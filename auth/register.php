<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'];
    $last_name  = $_POST['last_name'];
    $email      = $_POST['email'];
    $password   = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone      = $_POST['phone'];
    $university = $_POST['university'];
    $role       = $_POST['role'];

    // Check if email exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $error = "Email already registered!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, phone, university, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$first_name, $last_name, $email, $password, $phone, $university, $role])) {
            $success = "Registration successful! You can now sign in.";
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}

include '../includes/header.php';
?>

<section class="section">
    <div class="container container--narrow">
        <div class="room-card" style="padding: 40px;">
            <div style="text-align: center; margin-bottom: 30px;">
                <h1 style="font-size: 32px; margin-bottom: 10px;">Create Account</h1>
                <p style="color: var(--color-text-muted);">Join RoomKH to find or list rooms</p>
            </div>

            <?php if ($error): ?>
                <div style="background: rgba(181, 58, 42, 0.1); color: var(--color-error); padding: 12px; border-radius: var(--radius-md); margin-bottom: 20px; font-size: 14px; text-align: center; border: 1px solid var(--color-error);">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div style="background: var(--color-primary-highlight); color: var(--color-success); padding: 12px; border-radius: var(--radius-md); margin-bottom: 20px; font-size: 14px; text-align: center; border: 1px solid var(--color-success);">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="reg-fname">First Name</label>
                        <input type="text" name="first_name" id="reg-fname" placeholder="Sophea" required>
                    </div>
                    <div class="form-group">
                        <label for="reg-lname">Last Name</label>
                        <input type="text" name="last_name" id="reg-lname" placeholder="Chan" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg-email">Email Address</label>
                    <input type="email" name="email" id="reg-email" placeholder="your@email.com" required>
                </div>

                <div class="form-group">
                    <label for="reg-password">Password</label>
                    <input type="password" name="password" id="reg-password" placeholder="Create a strong password" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="reg-phone">Phone Number</label>
                        <input type="text" name="phone" id="reg-phone" placeholder="0xx xxx xxx">
                    </div>
                    <div class="form-group">
                        <label for="reg-university">University</label>
                        <input type="text" name="university" id="reg-university" placeholder="e.g. RUPP">
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg-role">I am a...</label>
                    <select name="role" id="reg-role">
                        <option value="student">Student searching for a room</option>
                        <option value="landlord">Landlord listing a property</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px; justify-content: center;">Create Account</button>
            </form>

            <div style="text-align: center; margin-top: 24px; font-size: 14px; color: var(--color-text-muted);">
                Already have an account? <a href="login.php" style="color: var(--color-primary); font-weight: 600;">Sign in</a>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
