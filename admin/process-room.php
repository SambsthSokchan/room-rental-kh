<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';
include '../includes/auth-check.php';

// Ensure user is admin
if ($_SESSION['role'] !== 'admin') {
    header("Location: /");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_id = $_POST['room_id'];
    $action  = $_POST['action'];

    if ($action === 'approve') {
        $status = 'approved';
    } elseif ($action === 'reject') {
        $status = 'rejected';
    } else {
        header("Location: dashboard.php");
        exit();
    }

    try {
        $stmt = $pdo->prepare("UPDATE rooms SET status = ? WHERE id = ?");
        $stmt->execute([$status, $room_id]);
        
        header("Location: dashboard.php?msg=" . ucfirst($status) . " successfully!");
        exit();
    } catch (Exception $e) {
        die("Error processing room: " . $e->getMessage());
    }
}
?>
