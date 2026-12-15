<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$auth = new Auth();
$conn = getDBConnection();

$userId  = $_SESSION['user_id'] ?? null;
$history = [];

if ($userId) {
    $stmt = $conn->prepare("SELECT * FROM check_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 30");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success' => true, 'history' => $history], JSON_UNESCAPED_UNICODE);
?>
