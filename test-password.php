<?php
include 'includes/db.php';
$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
$stmt->execute([password_hash('newpass', PASSWORD_DEFAULT), 2]); // User 2 is landlord

include 'class/User.php';
$u = new User();
$res = $u->login('landlord@test.com', 'newpass');
echo $res ? "SUCCESS" : "FAIL";
?>
