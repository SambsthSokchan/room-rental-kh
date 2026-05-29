<?php
session_start();
include '../includes/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Only students can leave reviews.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_SESSION['user_id'];
    $room_id = $_POST['room_id'] ?? 0;
    $rating = $_POST['rating'] ?? 0;
    $comment = trim($_POST['comment'] ?? '');

    if ($room_id <= 0 || $rating < 1 || $rating > 5 || empty($comment)) {
        echo json_encode(['success' => false, 'message' => 'Please provide a valid rating and comment.']);
        exit();
    }

    try {
        // Check if student has already reviewed this room
        $checkStmt = $pdo->prepare("SELECT id FROM reviews WHERE room_id = ? AND student_id = ?");
        $checkStmt->execute([$room_id, $student_id]);
        if ($checkStmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'You have already reviewed this room.']);
            exit();
        }

        $stmt = $pdo->prepare("INSERT INTO reviews (room_id, student_id, rating, comment) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$room_id, $student_id, $rating, $comment])) {
            echo json_encode(['success' => true, 'message' => 'Review submitted successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to submit review.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
