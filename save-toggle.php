<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'includes/db.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$room_id = (int)$_GET['id'];

// Check if already saved
$stmt = $pdo->prepare("SELECT id FROM saved_rooms WHERE student_id = ? AND room_id = ?");
$stmt->execute([$user_id, $room_id]);
$existing = $stmt->fetch();

if ($existing) {
    // Unsave
    $stmt = $pdo->prepare("DELETE FROM saved_rooms WHERE student_id = ? AND room_id = ?");
    $stmt->execute([$user_id, $room_id]);
    echo json_encode(['success' => true, 'action' => 'unsaved', 'message' => 'Removed from favorites']);
} else {
    // Save
    $stmt = $pdo->prepare("INSERT INTO saved_rooms (student_id, room_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $room_id]);
    echo json_encode(['success' => true, 'action' => 'saved', 'message' => 'Added to favorites']);
}
?>
