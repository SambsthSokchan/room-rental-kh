<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) {
    $project_root = str_replace('\\', '/', dirname(__DIR__));
    $doc_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    $relative_path = str_ireplace($doc_root, '', $project_root);
    $base_url = '/' . ltrim($relative_path, '/') . '/';
    header("Location: " . $base_url . "auth/login.php");
    exit();
}
?>
