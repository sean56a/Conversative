<?php
$host = 'sql311.infinityfree.com';          // InfinityFree MySQL host
$db   = 'if0_40585529_conversative_db';    // Your database name
$user = 'if0_40585529';                     // Your MySQL username
$pass = 'jTSkijQYKq8eiu';                     // Your MySQL password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    exit('Database connection failed: ' . $e->getMessage());
}
?>
