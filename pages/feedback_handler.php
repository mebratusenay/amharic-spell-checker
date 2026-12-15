<?php
ini_set('display_errors', 0);
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');

$message = trim($_POST['message'] ?? '');
if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'መልእክቱ ባዶ ነው።']);
    exit;
}

$conn   = getDBConnection();
$userId = $_SESSION['user_id'] ?? null;
$stmt   = $conn->prepare("INSERT INTO feedback (user_id, message) VALUES (?, ?)");
$stmt->bind_param("is", $userId, $message);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'ስህተት ተከስቷል።']);
}
?>
