<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=member;charset=utf8mb4', 'root', '');
    
    $pdo->exec('ALTER TABLE email_verifications ADD COLUMN course VARCHAR(100) DEFAULT NULL AFTER student_number');
    $pdo->exec('ALTER TABLE email_verifications ADD COLUMN year_level VARCHAR(10) DEFAULT NULL AFTER course');
    $pdo->exec('ALTER TABLE email_verifications ADD COLUMN section VARCHAR(20) DEFAULT NULL AFTER year_level');
    
    echo 'Columns added successfully to email_verifications table' . PHP_EOL;
    
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
?>