<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    
    $stmt = $pdo->prepare("UPDATE users SET landlord_request = 'pending' WHERE id = ?");
    if ($stmt->execute([$user_id])) {
        // Redirect back to profile with a success flag or just normal redirect
        header("Location: profile.php?request=success");
    } else {
        header("Location: profile.php?request=error");
    }
    exit();
}

header("Location: profile.php");
exit();
?>
