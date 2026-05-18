<?php
require_once __DIR__ . '/../config/database.php';

class UserModel {
    private $conn;

    public function __construct() {
        $db = new DBConnection();
        $this->conn = $db->connect();
    }

    public function authenticate($email, $password) {
        $stmt = $this->conn->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user && password_verify($password, $user['password_hash'])) {
            return $user;
        }
        return null;
    }

    public function create($name, $email, $password, $phone, $role, $profilePic = null) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare('INSERT INTO users (name, email, password_hash, phone, role, profile_pic, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())');
        $stmt->bind_param('ssssss', $name, $email, $hash, $phone, $role, $profilePic);
        $stmt->execute();
        return $this->conn->insert_id;
    }

    public function findById($id) {
        $stmt = $this->conn->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function findByEmail($email) {
        $stmt = $this->conn->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function updateBasic($id, $name, $phone, $profilePic = null) {
        if ($profilePic) {
            $stmt = $this->conn->prepare('UPDATE users SET name = ?, phone = ?, profile_pic = ? WHERE id = ?');
            $stmt->bind_param('sssi', $name, $phone, $profilePic, $id);
        } else {
            $stmt = $this->conn->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
            $stmt->bind_param('ssi', $name, $phone, $id);
        }
        return $stmt->execute();
    }

    public function changePassword($id, $password) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->bind_param('si', $hash, $id);
        return $stmt->execute();
    }

    public function listUsers($role = null) {
        if ($role) {
            $stmt = $this->conn->prepare('SELECT id, name, email, phone, role, is_active, created_at FROM users WHERE role = ? ORDER BY created_at DESC');
            $stmt->bind_param('s', $role);
        } else {
            $stmt = $this->conn->prepare('SELECT id, name, email, phone, role, is_active, created_at FROM users ORDER BY role, name');
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function toggleStatus($id) {
        $stmt = $this->conn->prepare('UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    public function deleteUser($id) {
        $stmt = $this->conn->prepare('DELETE FROM users WHERE id = ?');
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    public function countByRole($role) {
        $stmt = $this->conn->prepare('SELECT COUNT(*) AS total FROM users WHERE role = ?');
        $stmt->bind_param('s', $role);
        $stmt->execute();
        return (int)$stmt->get_result()->fetch_assoc()['total'];
    }
}
?>
