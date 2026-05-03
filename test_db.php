<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=member;charset=utf8mb4', 'root', '');
    echo 'Database connection successful' . PHP_EOL;
    
    $stmt = $pdo->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo 'Tables: ' . implode(', ', $tables) . PHP_EOL;
    
    // Check members table
    $stmt2 = $pdo->query('DESCRIBE members');
    $columns = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    $memberCols = array_column($columns, 'Field');
    $required = ['course', 'year_level', 'section'];
    $missing = array_diff($required, $memberCols);
    
    if (empty($missing)) {
        echo '✓ Members table has all required columns' . PHP_EOL;
    } else {
        echo '✗ Members table missing: ' . implode(', ', $missing) . PHP_EOL;
    }
    
    // Check email_verifications table
    $stmt3 = $pdo->query('DESCRIBE email_verifications');
    $columns3 = $stmt3->fetchAll(PDO::FETCH_ASSOC);
    $emailCols = array_column($columns3, 'Field');
    $missing2 = array_diff($required, $emailCols);
    
    if (empty($missing2)) {
        echo '✓ Email_verifications table has all required columns' . PHP_EOL;
    } else {
        echo '✗ Email_verifications table missing: ' . implode(', ', $missing2) . PHP_EOL;
    }
    
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
?>