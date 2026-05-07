<?php
$host     = 'localhost';
$dbname   = 'lost_found_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("<div style='font-family:sans-serif;padding:2rem;color:#991b1b;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;margin:2rem'>
        <strong>Database connection failed:</strong> " . htmlspecialchars($e->getMessage()) . "
        <br><small>Make sure XAMPP MySQL is running and the database 'lost_found_db' exists.</small>
    </div>");
}
?>
