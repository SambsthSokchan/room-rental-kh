<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';
require_once '../class/Room.php';

// Check authorization
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'landlord') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$room_id = isset($_POST['room_id']) ? (int)$_POST['room_id'] : 0;

if ($room_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid room ID']);
    exit();
}

$roomObj = new Room();
// Verify room belongs to landlord and delete
$success = $roomObj->deleteRoom($room_id, $_SESSION['user_id']);

if ($success === true) {
    echo json_encode(['success' => true, 'message' => 'Room successfully deleted.']);
} else if (is_string($success)) {
    echo json_encode(['success' => false, 'message' => $success]);
} else if ($success === 'PERMISSION_DENIED') {
    echo json_encode(['success' => false, 'message' => "Permission Denied. Room ID: $room_id, Landlord ID: " . $_SESSION['user_id']]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete room. It may not exist or you do not have permission.']);
}
?>
