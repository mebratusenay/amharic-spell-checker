<?php
require_once __DIR__ . '/../config/db.php';

class Auth {

    private $conn;

    public function __construct() {
        $this->conn = getDBConnection();
    }

    public function register($username, $email, $password, $role = 'user') {
        // Check if exists
        $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $stmt->bind_param("ss", $email, $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            return ['success' => false, 'message' => 'ተጠቃሚው አስቀድሞ ተመዝግቧል።'];
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare(
            "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("ssss", $username, $email, $hashed, $role);
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'ተመዝግቧል!'];
        }
        return ['success' => false, 'message' => 'ስህተት ተከስቷል።'];
    }

    public function login($email, $password) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['role']      = $user['role'];
            return ['success' => true, 'role' => $user['role']];
        }
        return ['success' => false, 'message' => 'ኢሜይሉ ወይም የይለፍ ቃሉ ትክክል አይደለም።'];
    }

    public function logout() {
        session_destroy();
        return ['success' => true];
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }

    public function getCurrentUser() {
        if (!$this->isLoggedIn()) return null;
        $stmt = $this->conn->prepare("SELECT id, username, email, role, created_at FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}
?>
