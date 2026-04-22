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
    header("Location: " . $_SERVER['HTTP_REFERER'] . "?error=Names cannot be empty");
    exit();
}

try {
    $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ?, university = ? WHERE id = ?");
    $stmt->execute([$first_name, $last_name, $phone, $university, $user_id]);

    // Update session variables so header/profile reflects changes immediately
    $_SESSION['first_name'] = $first_name;

    header("Location: " . $_SERVER['HTTP_REFERER'] . "?success=Profile updated successfully!");
    exit();

} catch (PDOException $e) {
    header("Location: " . $_SERVER['HTTP_REFERER'] . "?error=Database error: " . $e->getMessage());
    exit();
}
?>
