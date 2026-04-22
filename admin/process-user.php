<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../includes/db.php';

// Security: Only admins can perform these actions
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit();
}

$action   = $_POST['action']   ?? '';
$target_id = $_POST['user_id'] ?? 0;

if (!$target_id) {
    header("Location: dashboard.php?error=Invalid User ID");
    exit();
}

// Prevent admin from deleting themselves
if ($target_id == $_SESSION['user_id'] && $action === 'delete') {
    header("Location: dashboard.php?error=You cannot delete your own account");
    exit();
}

try {
    if ($action === 'delete') {
        // First delete their rooms (and room images will be handled by DB cascade if setup, or managed here)
        // For safety, let's just delete the user.
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$target_id]);
        
        header("Location: dashboard.php?success=User deleted successfully");
        exit();
    } 
    
    else if ($action === 'change_role') {
        $new_role = $_POST['new_role'] ?? '';
        if (in_array($new_role, ['student', 'landlord', 'admin'])) {
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$new_role, $target_id]);
            header("Location: dashboard.php?success=User role updated to " . ucfirst($new_role));
            exit();
        }
    }

    header("Location: dashboard.php?error=Unknown action");
    exit();

} catch (PDOException $e) {
    header("Location: dashboard.php?error=Database error: " . $e->getMessage());
    exit();
}
?>
