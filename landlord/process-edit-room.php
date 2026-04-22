<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';
include '../includes/auth-check.php';

if ($_SESSION['role'] !== 'landlord') {
    header("Location: ../");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $landlord_id = $_SESSION['user_id'];
    $room_id     = $_POST['room_id'];
    $title       = $_POST['title'];
    $description = $_POST['description'];
    $price       = $_POST['price'];
    $type        = $_POST['type'];
    $district    = $_POST['district'];
    $address     = $_POST['address'];

    try {
        $pdo->beginTransaction();

        // 1. Verify ownership before updating
        $stmt = $pdo->prepare("SELECT id FROM rooms WHERE id = ? AND landlord_id = ?");
        $stmt->execute([$room_id, $landlord_id]);
        if (!$stmt->fetch()) {
            throw new Exception("Unauthorized to edit this room.");
        }

        // 2. Update room details
        $stmt = $pdo->prepare("UPDATE rooms SET title = ?, description = ?, price = ?, type = ?, district = ?, address = ? WHERE id = ?");
        $stmt->execute([$title, $description, $price, $type, $district, $address, $room_id]);

        // 3. Handle new image uploads (if any)
        if (!empty($_FILES['images']['name'][0])) {
            $upload_dir = '../assets/images/rooms/';
            
            foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                $file_name = time() . '_' . $_FILES['images']['name'][$key];
                $target_file = $upload_dir . $file_name;
                
                if (move_uploaded_file($tmp_name, $target_file)) {
                    $db_path = '/assets/images/rooms/' . $file_name;
                    $stmt_img = $pdo->prepare("INSERT INTO room_images (room_id, image_path) VALUES (?, ?)");
                    $stmt_img->execute([$room_id, $db_path]);
                }
            }
        }

        $pdo->commit();
        header("Location: dashboard.php?success=Changes saved successfully!");
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error updating room: " . $e->getMessage());
    }
} else {
    header("Location: dashboard.php");
    exit();
}
?>
