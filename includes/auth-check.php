<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) {
    $script_path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $project_name = 'RoomKH';
    $pos = strpos($script_path, $project_name);
    $base_url = ($pos !== false) ? substr($script_path, 0, $pos + strlen($project_name)) . '/' : '/';
    header("Location: " . $base_url . "auth/login.php");
    exit();
}
?>
