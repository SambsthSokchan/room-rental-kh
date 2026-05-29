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
    $title       = $_POST['title'];
    $description = $_POST['description'];
    $price       = $_POST['price'];
    $type        = $_POST['type'];
    $district    = $_POST['district'];
    $address     = $_POST['address'];
    $latitude    = isset($_POST['latitude']) ? (float)$_POST['latitude'] : null;
    $longitude   = isset($_POST['longitude']) ? (float)$_POST['longitude'] : null;
    $status      = 'pending'; // Changed to pending to require admin approval

    try {
        $pdo->beginTransaction();

        // 1. Insert room details
        $stmt = $pdo->prepare("INSERT INTO rooms (landlord_id, title, description, price, type, district, address, latitude, longitude, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$landlord_id, $title, $description, $price, $type, $district, $address, $latitude, $longitude, $status]);
        $room_id = $pdo->lastInsertId();

        // 2. Handle image uploads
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
        header("Location: dashboard.php?success=Room listed successfully!");
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error: " . $e->getMessage());
    }
}
?>
