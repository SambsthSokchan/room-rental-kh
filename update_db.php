<?php
include 'includes/db.php';
try {
    $pdo->exec("ALTER TABLE rooms ADD COLUMN latitude DECIMAL(10,8) NULL AFTER address, ADD COLUMN longitude DECIMAL(11,8) NULL AFTER latitude");
    echo "Success";
} catch (Exception $e) {
    echo $e->getMessage();
}
