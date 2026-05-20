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
    
    else if ($action === 'update') {
        $first_name = trim($_POST['first_name']);
        $last_name  = trim($_POST['last_name']);
        $phone      = trim($_POST['phone']);
        $university = trim($_POST['university']);
        $role       = $_POST['role'] ?? 'student';

        if (empty($first_name) || empty($last_name)) {
            header("Location: dashboard.php?error=Names cannot be empty");
            exit();
        }

        if (!in_array($role, ['student', 'landlord', 'admin'])) {
            header("Location: dashboard.php?error=Invalid role");
            exit();
        }

        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, phone = ?, university = ?, role = ? WHERE id = ?");
        $stmt->execute([$first_name, $last_name, $phone, $university, $role, $target_id]);

        // Optional Password Update
        if (!empty($_POST['password'])) {
            $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $target_id]);
        }
        
        header("Location: dashboard.php?success=User updated successfully");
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
    
    else if ($action === 'approve_landlord') {
        $stmt = $pdo->prepare("UPDATE users SET role = 'landlord', landlord_request = 'none' WHERE id = ?");
        $stmt->execute([$target_id]);
        header("Location: dashboard.php?success=Landlord request approved");
        exit();
    }
    
    else if ($action === 'reject_landlord') {
        $stmt = $pdo->prepare("UPDATE users SET landlord_request = 'none' WHERE id = ?");
        $stmt->execute([$target_id]);
        header("Location: dashboard.php?success=Landlord request rejected");
        exit();
    }

    header("Location: dashboard.php?error=Unknown action");
    exit();

} catch (PDOException $e) {
    header("Location: dashboard.php?error=Database error: " . $e->getMessage());
    exit();
}
?>
