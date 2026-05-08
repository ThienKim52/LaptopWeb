<?php
// models/UserModel.php

class UserModel {
    private $conn;

    // Pass PDO connection via constructor
    public function __construct(PDO $db_conn) {
        $this->conn = $db_conn;
    }

    // Check if username/email exists
    public function userExists($email) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetchColumn() > 0;
    }

    // Create new user
    public function createUser($email, $password, $full_name = null, $is_admin = 0) {
        if (empty($full_name)) {
            $parts = explode('@', $email);
            $full_name = $parts[0] ?? 'User';
        }
        
        $stmt = $this->conn->prepare(
            "INSERT INTO users (email, fullname, password_hash, is_active) VALUES (?, ?, ?, 1)"
        );
        $success = $stmt->execute([$email, $full_name, password_hash($password, PASSWORD_DEFAULT)]);
        
        if ($success) {
            $userId = $this->conn->lastInsertId();
            if ($is_admin) {
                $stmtAdmin = $this->conn->prepare("INSERT INTO admins (user_id) VALUES (?)");
                $stmtAdmin->execute([$userId]);
            } else {
                $stmtMember = $this->conn->prepare("INSERT INTO members (user_id) VALUES (?)");
                $stmtMember->execute([$userId]);
            }
            return true;
        }
        return false;
    }

    // Authenticate user
    public function authenticate($email, $password) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Support backwards compatibility for controllers expecting these keys
            $user['username'] = $user['email'];
            $user['is_admin'] = $this->isAdmin($user['id']) ? 1 : 0;
            return $user;
        }
        return false;
    }

    // Check if user is admin
    public function isAdmin($userId) {
        // Fallback for when email is passed instead of ID
        if (!is_numeric($userId)) {
            $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$userId]);
            $userId = $stmt->fetchColumn();
        }
        
        if (!$userId) return false;

        $stmt = $this->conn->prepare("SELECT 1 FROM admins WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetchColumn() > 0;
    }
}
