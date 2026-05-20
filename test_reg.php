<?php
require_once 'includes/db.php';
require_once 'class/User.php';

$userObj = new User();
$data = [
    'first_name' => 'Test',
    'last_name' => 'User',
    'email' => 'test_user_new@example.com',
    'password' => '123456',
    'phone' => '123123123',
    'university' => 'RUPP',
    'role' => 'student'
];

try {
    $result = $userObj->register($data);
    echo "Result: " . ($result ? 'true' : 'false') . "\n";
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}
?>
