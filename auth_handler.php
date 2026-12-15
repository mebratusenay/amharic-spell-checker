<?php
ini_set('display_errors', 0);

// Require db.php first — it calls session_start() before any header is sent.
require_once __DIR__ . '/config/db.php';

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/includes/auth.php';

$auth   = new Auth();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        $email    = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        echo json_encode($auth->login($email, $password));
        break;

    case 'register':
        $username = $_POST['username'] ?? '';
        $email    = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        echo json_encode($auth->register($username, $email, $password));
        break;

    case 'logout':
        echo json_encode($auth->logout());
        break;

    case 'check':
        echo json_encode([
            'logged_in' => $auth->isLoggedIn(),
            'is_admin'  => $auth->isAdmin(),
            'user'      => $auth->getCurrentUser()
        ]);
        break;

    default:
        echo json_encode(['error' => 'Unknown action']);
}
?>
