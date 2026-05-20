<?php
header('Content-Type: application/json');
session_start();
require_once 'class/Message.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to send messages']);
    exit();
}

$sender_id = $_SESSION['user_id'];
$receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
$room_id = isset($_POST['room_id']) ? (int)$_POST['room_id'] : 0;
$message_content = isset($_POST['message']) ? trim($_POST['message']) : '';

if (empty($message_content)) {
    echo json_encode(['success' => false, 'message' => 'Message content cannot be empty']);
    exit();
}

if ($receiver_id === 0 || $room_id === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid room or receiver information']);
    exit();
}

$messageObj = new Message();
$success = $messageObj->sendMessage($sender_id, $receiver_id, $room_id, $message_content);

if ($success) {
    echo json_encode(['success' => true, 'message' => 'Message sent successfully!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to send message. Please try again.']);
}
