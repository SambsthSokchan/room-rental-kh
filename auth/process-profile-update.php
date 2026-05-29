<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit();
}

$user_id    = $_SESSION['user_id'];
$first_name = trim($_POST['first_name']);
$last_name  = trim($_POST['last_name']);
$phone      = trim($_POST['phone']);
$university = trim($_POST['university']);

// Basic validation
if (empty($first_name) || empty($last_name)) {
    $redirect_url = strtok($_SERVER['HTTP_REFERER'], '?');
    header("Location: " . $redirect_url . "?error=Names cannot be empty");
    exit();
}

if (preg_match('/\d/', $first_name) || preg_match('/\d/', $last_name)) {
    $redirect_url = strtok($_SERVER['HTTP_REFERER'], '?');
    header("Location: " . $redirect_url . "?error=Names cannot contain numbers");
    exit();
}

// Check if name is already taken by another user
$name_check = $pdo->prepare("SELECT id FROM users WHERE first_name = ? AND last_name = ? AND id != ?");
$name_check->execute([$first_name, $last_name, $user_id]);
if ($name_check->rowCount() > 0) {
    $redirect_url = strtok($_SERVER['HTTP_REFERER'], '?');
    header("Location: " . $redirect_url . "?error=This name combination already exists");
    exit();
}

// Handle Profile Image Upload
$profile_image = null;
if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../uploads/profiles/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $file_ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];

    if (in_array($file_ext, $allowed_extensions)) {
        $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_ext;
        $dest_path = $upload_dir . $new_filename;

        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $dest_path)) {
            $profile_image = 'uploads/profiles/' . $new_filename;
        }
    }
}

try {
    if ($profile_image) {
        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ?, university = ?, profile_image = ? WHERE id = ?");
        $stmt->execute([$first_name, $last_name, $phone, $university, $profile_image, $user_id]);
        $_SESSION['profile_image'] = $profile_image;
    } else {
        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ?, university = ? WHERE id = ?");
        $stmt->execute([$first_name, $last_name, $phone, $university, $user_id]);
    }

    if (!empty($_POST['new_password'])) {
        $hashed_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $user_id]);
    }

    // Update session variables so header/profile reflects changes immediately
    $_SESSION['first_name'] = $first_name;

    // Clean the referer URL to prevent stacking success/error parameters
    $redirect_url = strtok($_SERVER['HTTP_REFERER'], '?');
    header("Location: " . $redirect_url . "?success=Profile updated successfully!");
    exit();

} catch (PDOException $e) {
    $redirect_url = strtok($_SERVER['HTTP_REFERER'], '?');
    header("Location: " . $redirect_url . "?error=Database error: " . $e->getMessage());
    exit();
}
?>
