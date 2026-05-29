<?php
$host = "127.0.0.1";
$dbname = "room_rental";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

function getImageUrl($path, $baseUrl = '') {
    if (empty($path)) return $baseUrl . 'assets/images/hero.png';
    // If it starts with /assets/, remove the leading slash to make it relative to project root
    if (strpos($path, '/assets/') === 0) {
        return $baseUrl . ltrim($path, '/');
    }
    // If it's already a clean assets path
    if (strpos($path, 'assets/') === 0) {
        return $baseUrl . $path;
    }
    // If it's a full URL
    if (strpos($path, 'http') === 0) {
        return $path;
    }
    // Default to uploads folder
    return $baseUrl . 'uploads/rooms/' . $path;
}
?>
