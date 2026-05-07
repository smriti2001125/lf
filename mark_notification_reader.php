<?php
session_start();
require_once 'includes/db.php';
if (isset($_SESSION['user_id']) && isset($_GET['id'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")
        ->execute([(int)$_GET['id'], $_SESSION['user_id']]);
}
header('Content-Type: application/json');
echo json_encode(['success' => true]);
?>